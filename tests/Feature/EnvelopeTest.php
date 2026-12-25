<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class EnvelopeTest extends TestCase
{
    use RefreshDatabase;

    public static function failures(): array
    {
        return [
            'unknown address' => ['GET', '/nothing/here', 404],
            'unknown user' => ['GET', '/api/v1/users/999', 404],
            'id that is not a number' => ['GET', '/api/v1/users/abc', 404],
            'id that fits no column' => ['GET', '/api/v1/users/99999999999999999999', 404],
            'wrong method' => ['DELETE', '/api/v1/ping', 405],
            'missing rights' => ['POST', '/api/v1/users', 403],
            'bad query' => ['GET', '/api/v1/users?per_page=1000', 422],
        ];
    }

    #[DataProvider('failures')]
    public function test_failures_have_one_shape(string $method, string $uri, int $status): void
    {
        $token = $this->login(User::factory()->create());

        $response = $this->api($method, $uri, $token)->assertStatus($status)->assertJsonPath('success', false);

        $this->assertNotEmpty($response->json('message'));
        $this->assertStringNotContainsString('App\\', $response->getContent());
    }

    public function test_a_browser_gets_json_too(): void
    {
        $this->get('/api/v1/users', ['Accept' => 'text/html'])
            ->assertStatus(401)
            ->assertHeader('WWW-Authenticate', 'Bearer')
            ->assertExactJson(['success' => false, 'message' => 'Please log in.']);
    }

    public function test_a_crash_tells_the_visitor_nothing(): void
    {
        Route::get('crash', fn () => throw new RuntimeException('password of the database'));

        $this->getJson('/crash')->assertStatus(500)
            ->assertExactJson(['success' => false, 'message' => 'Something went wrong on our side.']);

        config(['app.debug' => true]);
        $this->getJson('/crash')->assertStatus(500)->assertJsonPath('debug.message', 'password of the database');
    }

    public function test_a_status_without_a_text_of_ours_keeps_its_message(): void
    {
        Route::get('teapot', fn () => abort(418, 'Short and stout', ['X-Handle' => 'here']));

        $this->getJson('/teapot')->assertStatus(418)
            ->assertJsonPath('message', 'Short and stout')
            ->assertHeader('X-Handle', 'here');
    }

    public function test_broken_json_is_named_as_such(): void
    {
        $this->call('POST', '/api/v1/auth/login', server: ['CONTENT_TYPE' => 'application/json'], content: '{"email": "a@b.c",}')
            ->assertStatus(400)->assertJsonPath('message', 'The body is not valid JSON.');

        $this->call('POST', '/api/v1/auth/login', server: ['CONTENT_TYPE' => 'application/json'], content: '')
            ->assertStatus(422);
    }

    public static function unstorableTexts(): array
    {
        return [
            'not UTF-8' => ['application/x-www-form-urlencoded', "name=\xff&email=a@example.com&password=long+enough"],
            'a NUL byte' => ['application/json', '{"name":"Ann","email":"a@example.com","password":"long\u0000enough"}'],
        ];
    }

    /** One such name in the table, and nobody could read the list of users any more. */
    #[DataProvider('unstorableTexts')]
    public function test_text_that_cannot_be_stored_or_answered_is_refused(string $type, string $body): void
    {
        parse_str($type === 'application/json' ? '' : $body, $form);
        $token = $this->login(User::factory()->admin()->create());

        $this->call('POST', '/api/v1/users', $form, server: ['CONTENT_TYPE' => $type, 'HTTP_AUTHORIZATION' => "Bearer $token"], content: $body)
            ->assertStatus(400)->assertJsonPath('success', false);

        $this->api('GET', '/api/v1/users', $token)->assertOk()->assertJsonCount(1, 'data');
        $this->api('GET', '/api/v1/users?cursor=%FF', $token)->assertStatus(400);
    }

    public function test_health(): void
    {
        $this->getJson('/health')->assertOk()->assertExactJson(['success' => true, 'data' => ['status' => 'ok']]);

        Cache::shouldReceive('put')->andThrow(new RuntimeException('redis://user:secret@cache'));

        $this->getJson('/health')->assertStatus(503)
            ->assertJsonPath('errors', ['cache' => ['unreachable']])
            ->assertDontSee('secret');
    }

    public function test_health_without_a_database(): void
    {
        DB::shouldReceive('select')->andThrow(new RuntimeException('no route to host'));

        $this->getJson('/health')->assertStatus(503)->assertJsonPath('errors', ['database' => ['unreachable']]);
    }
}
