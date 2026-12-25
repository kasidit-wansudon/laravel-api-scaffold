<?php

namespace Tests\Feature;

use App\Models\PersonalAccessToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_me_logout(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create(['email' => 'Ann@Example.com']);

        $response = $this->postJson('/api/v1/auth/login', ['email' => 'ANN@example.com', 'password' => 'password', 'device_name' => 'phone'])
            ->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.expires_at', now()->addHour()->toJSON());
        $token = $response->json('data.token');

        $this->api('GET', '/api/v1/auth/me', $token)->assertOk()
            ->assertJsonPath('data.email', 'ann@example.com')
            ->assertJsonPath('data.last_login_ip', '127.0.0.1')
            ->assertJsonMissingPath('data.password');
        $this->assertSame('phone', $user->tokens()->sole()->name);

        $this->api('POST', '/api/v1/auth/logout', $token)->assertOk()->assertJsonPath('success', true);
        $this->api('GET', '/api/v1/auth/me', $token)->assertStatus(401);
    }

    public function test_logout_ends_one_session_only(): void
    {
        $user = User::factory()->create();
        [$phone, $laptop] = [$this->login($user), $this->login($user)];

        $this->api('POST', '/api/v1/auth/logout', $phone)->assertOk();
        $this->api('GET', '/api/v1/auth/me', $laptop)->assertOk();
    }

    public function test_unknown_wrong_and_disabled_look_the_same(): void
    {
        $ann = User::factory()->create();
        $bob = User::factory()->create(['is_active' => false]);

        $answers = collect([
            [$ann->email, 'wrong password'],
            [$bob->email, 'password'],
            ['nobody@example.com', 'password'],
        ])->map(fn ($try) => $this->postJson('/api/v1/auth/login', ['email' => $try[0], 'password' => $try[1]])
            ->assertStatus(401)->getContent());

        $this->assertCount(1, $answers->unique());
    }

    public function test_an_unknown_address_takes_as_long_as_a_wrong_password(): void
    {
        $user = User::factory()->create();
        $work = 0;
        $hasher = app('hash')->driver();
        Hash::shouldReceive('make')->andReturnUsing(function ($value) use (&$work, $hasher) {
            $work++;

            return $hasher->make($value);
        });
        Hash::shouldReceive('check')->andReturnUsing(function ($value, $hash) use (&$work, $hasher) {
            $work++;

            return $hasher->check($value, $hash);
        });

        foreach ([$user->email, 'nobody@example.com'] as $email) {
            $work = 0;
            $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => 'wrong'])->assertStatus(401);
            $this->assertSame(1, $work, $email);
        }
    }

    /** MySQL finds "ann" when asked for "ánn", and every spelling would have five tries of its own. */
    public function test_another_spelling_of_the_address_does_not_log_in(): void
    {
        User::factory()->create(['email' => 'ann@example.com']);

        $this->postJson('/api/v1/auth/login', ['email' => 'ánn@example.com', 'password' => 'password'])->assertStatus(401);
    }

    public function test_refresh_replaces_the_token(): void
    {
        $old = $this->login(User::factory()->create());

        $new = $this->api('POST', '/api/v1/auth/refresh', $old)->assertOk()->json('data.token');

        $this->assertNotSame($old, $new);
        $this->api('GET', '/api/v1/auth/me', $old)->assertStatus(401);
        $this->api('POST', '/api/v1/auth/refresh', $old)->assertStatus(401);
        $this->api('GET', '/api/v1/auth/me', $new)->assertOk();
    }

    public function test_an_expired_token_can_be_refreshed_and_nothing_else(): void
    {
        $token = $this->login(User::factory()->create());
        $this->travel(61)->minutes();

        $this->api('GET', '/api/v1/auth/me', $token)->assertStatus(401);
        $this->api('POST', '/api/v1/auth/logout', $token)->assertStatus(401);
        $this->api('POST', '/api/v1/auth/refresh', $token)->assertOk();
    }

    public function test_refreshing_does_not_prolong_the_session(): void
    {
        config(['api.tokens.session_days' => 2]);
        $token = $this->login(User::factory()->create());
        $end = PersonalAccessToken::sole()->session_expires_at;

        $this->travelTo($end->copy()->subMinutes(10));
        $response = $this->api('POST', '/api/v1/auth/refresh', $token)->assertOk()
            ->assertJsonPath('data.session_expires_at', $end->toJSON())
            ->assertJsonPath('data.expires_at', $end->toJSON());

        $this->travelTo($end->copy()->addSecond());
        $this->api('POST', '/api/v1/auth/refresh', $response->json('data.token'))->assertStatus(401);
    }

    public function test_a_token_that_fits_no_column_is_just_wrong(): void
    {
        $this->api('GET', '/api/v1/auth/me', '99999999999999999999|abc')->assertStatus(401);
    }

    public function test_a_session_cookie_does_not_open_the_api(): void
    {
        $this->actingAs(User::factory()->create(), 'web')->getJson('/api/v1/auth/me')->assertStatus(401);
    }
}
