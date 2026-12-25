<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_are_counted_one_by_one(): void
    {
        [$ann, $bob] = [$this->login(User::factory()->create()), $this->login(User::factory()->create())];
        config(['api.rate_limits.user' => 2]);

        $this->api('GET', '/api/v1/auth/me', $ann)->assertOk();
        $this->api('GET', '/api/v1/auth/me', $ann)->assertOk();
        $limited = $this->api('GET', '/api/v1/auth/me', $ann)->assertStatus(429)
            ->assertExactJson(['success' => false, 'message' => 'Too many requests. Please try again later.']);
        $this->assertGreaterThan(0, (int) $limited->headers->get('Retry-After'));

        $this->api('GET', '/api/v1/auth/me', $bob)->assertOk();

        $this->travel(61)->seconds();
        $this->api('GET', '/api/v1/auth/me', $ann)->assertOk();
    }

    public function test_guests_and_invented_tokens_are_counted_by_address(): void
    {
        config(['api.rate_limits.guest' => 2]);

        $this->api('GET', '/api/v1/ping')->assertOk();
        $this->api('GET', '/api/v1/auth/me', '1|invented')->assertStatus(401);
        $this->api('GET', '/api/v1/auth/me', '2|invented')->assertStatus(429);

        $this->serverVariables = ['REMOTE_ADDR' => '192.0.2.7'];
        $this->api('GET', '/api/v1/ping')->assertOk();
    }

    public function test_guessing_a_password_ends_after_five_tries_and_blocks_nobody_else(): void
    {
        $user = User::factory()->create();
        $try = fn (string $email, string $password) => $this->postJson('/api/v1/auth/login', compact('email', 'password'));

        foreach (range(1, 5) as $i) {
            $try($i % 2 ? $user->email : strtoupper($user->email), "guess $i")->assertStatus(401);
        }
        $try($user->email, 'password')->assertStatus(429);
        $try('somebody@example.com', 'x')->assertStatus(401);

        $this->serverVariables = ['REMOTE_ADDR' => '192.0.2.7'];
        $try($user->email, 'password')->assertOk();
    }

    public function test_trying_one_password_on_many_accounts_ends_after_thirty(): void
    {
        foreach (range(1, 30) as $i) {
            $this->postJson('/api/v1/auth/login', ['email' => "user$i@example.com", 'password' => 'summer'])->assertStatus(401);
        }
        $this->postJson('/api/v1/auth/login', ['email' => 'user31@example.com', 'password' => 'summer'])->assertStatus(429);
    }

    public function test_a_forwarded_address_counts_only_from_a_trusted_proxy(): void
    {
        config(['api.rate_limits.guest' => 1]);
        $ping = fn (string $client) => $this->getJson('/api/v1/ping', ['X-Forwarded-For' => $client]);

        $ping('198.51.100.1')->assertOk();
        $ping('198.51.100.2')->assertStatus(429);

        config(['trustedproxy.proxies' => '127.0.0.1']);
        $ping('198.51.100.3')->assertOk();
        $ping('198.51.100.3')->assertStatus(429);
        $ping('198.51.100.4')->assertOk();
    }

    public function test_an_address_that_is_no_text_is_a_wrong_input(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => ['x'], 'password' => ['y']])->assertStatus(422);
    }
}
