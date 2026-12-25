<?php

namespace Tests\Feature;

use App\Models\PersonalAccessToken;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/** Requests that really arrive at the same moment, each in a PHP process of its own. */
class RaceTest extends TestCase
{
    use DatabaseMigrations;

    /**
     * @param  list<array{string, string, string, array}>  $requests  method, uri, token, body
     * @param  ?callable  $meanwhile  runs here as soon as the requests are on their way
     * @return list<int> the status codes, sorted
     */
    private function atOnce(array $requests, ?callable $meanwhile = null): array
    {
        $folder = storage_path('framework/testing/race-'.uniqid());
        File::makeDirectory($folder);

        try {
            $running = array_map(fn (int $i, array $request) => Process::timeout(110)->start([
                PHP_BINARY, base_path('tests/worker.php'), $folder, (string) $i,
                $request[0], $request[1], $request[2], json_encode((object) ($request[3] ?? [])),
            ]), array_keys($requests), $requests);

            $deadline = time() + 100;
            while (count(glob("$folder/ready-*")) < count($requests)) {
                $this->assertLessThan($deadline, time(), 'The processes did not start: '.$running[0]->latestErrorOutput());
                usleep(5000);
            }
            touch("$folder/go");
            $meanwhile && $meanwhile();

            return collect($running)->map(fn ($process) => (int) $process->wait()->throw()->output())->sort()->values()->all();
        } finally {
            File::deleteDirectory($folder);
        }
    }

    public function test_a_token_is_exchanged_once(): void
    {
        $token = $this->login(User::factory()->create());

        $this->assertSame([200, 401, 401, 401, 401, 401], $this->atOnce(array_fill(0, 6, ['POST', '/api/v1/auth/refresh', $token])));
        $this->assertSame(1, PersonalAccessToken::count());
    }

    public function test_two_administrators_cannot_remove_each_other(): void
    {
        [$ann, $bob] = User::factory(2)->admin()->create();
        $token = $this->login($bob);

        // Ann's request has demoted Bob and is not finished when Bob's request to demote Ann arrives.
        DB::beginTransaction();
        $bob->update(['is_admin' => false]);

        $codes = $this->atOnce([['PUT', "/api/v1/users/$ann->id", $token, ['is_admin' => false]]], function () {
            usleep(700_000);
            DB::commit();
        });

        $this->assertSame([409], $codes);
        $this->assertTrue($ann->fresh()->is_admin);
    }

    public function test_the_old_password_is_worth_nothing_once_it_is_changed(): void
    {
        $user = User::factory()->create();

        // The change is on its way when somebody logs in with the password that is still valid for him.
        DB::beginTransaction();
        $user->update(['password' => 'a new password']);

        $codes = $this->atOnce([['POST', '/api/v1/auth/login', '', ['email' => $user->email, 'password' => 'password']]], function () {
            usleep(700_000);
            DB::commit();
        });

        $this->assertSame([401], $codes);
        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_a_session_that_is_being_refreshed_ends_with_the_password(): void
    {
        $user = User::factory()->create();
        $this->login($user);
        $reset = ['email' => $user->email, 'token' => Password::createToken($user), 'password' => 'a new password'];

        // The old token is gone and the new one not visible yet when the password is reset.
        DB::beginTransaction();
        PersonalAccessToken::sole()->rotate();

        $codes = $this->atOnce([['POST', '/api/v1/auth/reset-password', '', $reset]], function () {
            usleep(700_000);
            DB::commit();
        });

        $this->assertSame([200], $codes);
        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_the_same_address_is_registered_once(): void
    {
        $token = $this->login(User::factory()->admin()->create());
        $new = ['name' => 'Ann', 'email' => 'ann@example.com', 'password' => 'long enough'];

        $codes = $this->atOnce(array_fill(0, 6, ['POST', '/api/v1/users', $token, $new]));

        $this->assertSame(201, $codes[0]);
        $this->assertEmpty(array_diff(array_slice($codes, 1), [409, 422]));
        $this->assertSame(1, User::where('email', 'ann@example.com')->count());
    }
}
