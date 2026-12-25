<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VersionTest extends TestCase
{
    use RefreshDatabase;

    public function test_v2_changes_the_user_and_the_list_and_keeps_the_rest(): void
    {
        $user = User::factory()->create();
        $token = $this->login($user);

        $this->api('GET', '/api/v1/auth/me', $token)->assertJsonPath('data.is_active', true)->assertJsonMissingPath('data.status');
        foreach (['auth/me', "users/$user->id"] as $path) {
            $this->api('GET', "/api/v2/$path", $token)->assertOk()
                ->assertJsonPath('data.status', 'active')
                ->assertJsonPath('data.preferences.locale', 'en')
                ->assertJsonMissingPath('data.is_active');
        }
        $this->api('GET', '/api/v2/users', $token)
            ->assertJsonPath('meta.pagination', ['per_page' => 20, 'next_cursor' => null, 'prev_cursor' => null]);
        $this->api('POST', '/api/v2/auth/refresh', $token)->assertOk();
    }

    public function test_the_end_of_a_version_is_announced_and_then_happens(): void
    {
        $this->travelTo('2027-06-15');
        $this->getJson('/api/v1/ping')->assertOk()->assertHeaderMissing('Deprecation')->assertHeaderMissing('Sunset');

        config(['api.versions.v1.deprecated_at' => '2027-06-01', 'api.versions.v1.sunset_at' => '2027-12-31']);

        // Errors carry the headers as well, they are often the only thing somebody looks at.
        foreach (['/api/v1/ping' => 200, '/api/v1/auth/me' => 401] as $uri => $status) {
            $this->getJson($uri)->assertStatus($status)
                ->assertHeader('Deprecation', '@1811808000')
                ->assertHeader('Sunset', 'Fri, 31 Dec 2027 00:00:00 GMT')
                ->assertHeader('Link', '<http://localhost:8000/api/v2>; rel="successor-version"');
        }
        $this->getJson('/api/v2/ping')->assertOk()->assertHeaderMissing('Deprecation');

        $this->travelTo('2027-12-31 00:00:01');
        $this->getJson('/api/v1/ping')->assertStatus(410)->assertJsonPath('message', 'API v1 has been switched off, use v2.');
        $this->getJson('/api/v2/ping')->assertOk();
    }
}
