<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Goes through the real login, so that tests use what a client gets. */
    protected function login(User $user, string $password = 'password'): string
    {
        return $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => $password])
            ->assertOk()->json('data.token');
    }

    /** Every call is a new request with a new guard, as it is outside of tests. */
    protected function api(string $method, string $uri, ?string $token = null, array $data = [], array $headers = [])
    {
        $this->app['auth']->forgetGuards();

        return $this->json($method, $uri, $data, $headers + ($token ? ['Authorization' => "Bearer $token"] : []));
    }
}
