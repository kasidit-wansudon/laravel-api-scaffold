<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_administrator_manages_users(): void
    {
        $token = $this->login(User::factory()->admin()->create());

        $id = $this->api('POST', '/api/v1/users', $token, ['name' => 'Ann', 'email' => 'Ann@Example.com', 'password' => 'long enough', 'locale' => 'th'])
            ->assertStatus(201)
            ->assertJsonPath('data.email', 'ann@example.com')
            ->assertJsonPath('data.locale', 'th')
            ->assertJsonPath('data.is_admin', false)
            ->json('data.id');

        $this->api('PUT', "/api/v1/users/$id", $token, ['name' => 'Anna'])->assertOk()->assertJsonPath('data.name', 'Anna');
        $this->login(User::find($id), 'long enough');
        $this->api('DELETE', "/api/v1/users/$id", $token)->assertOk();
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $id]);
        $this->api('GET', "/api/v1/users/$id", $token)->assertStatus(404);
    }

    public function test_members_read_but_do_not_write(): void
    {
        $user = User::factory()->create();
        $token = $this->login($user);

        $this->api('GET', '/api/v1/users', $token)->assertOk();
        $this->api('PUT', "/api/v1/users/$user->id", $token, ['is_admin' => true])->assertStatus(403);
        $this->api('DELETE', "/api/v1/users/$user->id", $token)->assertStatus(403);
        $this->assertFalse($user->fresh()->is_admin);
    }

    public function test_members_do_not_see_addresses_of_others(): void
    {
        $other = User::factory()->create();
        $user = User::factory()->create();
        $token = $this->login($user);

        foreach (['v1' => 'last_login_ip', 'v2' => 'last_login'] as $version => $private) {
            $this->api('GET', "/api/$version/users/$other->id", $token)->assertOk()
                ->assertJsonMissingPath('data.email')->assertJsonMissingPath("data.$private");
            $this->api('GET', "/api/$version/users/$user->id", $token)->assertOk()
                ->assertJsonPath('data.email', $user->email);
        }
    }

    public function test_the_address_is_unique_without_regard_to_case(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@example.com']);
        $token = $this->login($admin);
        $new = ['name' => 'Copy', 'email' => 'ADMIN@example.com', 'password' => 'long enough'];

        $this->api('POST', '/api/v1/users', $token, $new)->assertStatus(422)->assertJsonValidationErrorFor('email');
        $this->api('PUT', "/api/v1/users/$admin->id", $token, ['email' => 'ADMIN@example.com'])->assertOk();
    }

    public function test_disabling_or_a_new_password_ends_the_sessions(): void
    {
        $admin = $this->login(User::factory()->admin()->create());

        foreach ([['is_active' => false], ['password' => 'something else']] as $change) {
            $user = User::factory()->create();
            $token = $this->login($user);

            $this->api('PUT', "/api/v1/users/$user->id", $admin, ['name' => 'New name'])->assertOk();
            $this->api('GET', '/api/v1/auth/me', $token)->assertOk();

            $this->api('PUT', "/api/v1/users/$user->id", $admin, $change)->assertOk();
            $this->api('GET', '/api/v1/auth/me', $token)->assertStatus(401);

            // Enabled again, but not logged in again.
            $this->api('PUT', "/api/v1/users/$user->id", $admin, ['is_active' => true])->assertOk();
            $this->api('GET', '/api/v1/auth/me', $token)->assertStatus(401);
        }
    }

    public function test_a_user_disabled_in_the_database_is_out_at_once(): void
    {
        $user = User::factory()->create();
        $token = $this->login($user);

        User::whereKey($user->id)->update(['is_active' => false]);

        $this->api('GET', '/api/v1/auth/me', $token)->assertStatus(401);
        $this->api('POST', '/api/v1/auth/refresh', $token)->assertStatus(401);
    }

    public function test_the_first_administrator_comes_from_the_command_line(): void
    {
        $ann = User::factory()->create(['email' => 'ann@example.com']);
        $stranger = $this->login($ann);
        $ann->update(['is_active' => false]);

        $this->artisan('make:admin', ['email' => 'ANN@example.com'])
            ->expectsQuestion('Password', 'typed by hand')
            ->assertSuccessful();

        $this->login($ann->refresh(), 'typed by hand');
        $this->assertTrue($ann->is_admin);
        $this->api('GET', '/api/v1/auth/me', $stranger)->assertStatus(401);
    }

    public function test_one_administrator_has_to_remain(): void
    {
        $last = User::factory()->admin()->create();
        User::factory()->admin()->create(['is_active' => false]);
        $token = $this->login($last);

        foreach ([['is_admin' => false], ['is_active' => false]] as $change) {
            $this->api('PUT', "/api/v1/users/$last->id", $token, $change)->assertStatus(409)
                ->assertJsonPath('message', 'At least one active administrator has to remain.');
        }
        $this->api('DELETE', "/api/v1/users/$last->id", $token)->assertStatus(409);

        User::factory()->admin()->create();
        $this->api('PUT', "/api/v1/users/$last->id", $token, ['is_admin' => false])->assertOk();
    }
}
