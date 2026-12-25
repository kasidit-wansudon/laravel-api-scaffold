<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_header_chooses_the_language_until_the_user_is_known(): void
    {
        $thai = ['Accept-Language' => 'fr;q=0.9, th-TH;q=0.8, en;q=0.1'];

        $this->getJson('/api/v1/auth/me', $thai)->assertJsonPath('message', 'กรุณาเข้าสู่ระบบ')->assertHeader('Vary', 'Accept-Language');
        $this->getJson('/nothing', $thai)->assertJsonPath('message', 'ไม่พบข้อมูล');
        $this->getJson('/nothing', ['Accept-Language' => 'fr'])->assertJsonPath('message', 'Not found.');

        $token = $this->login(User::factory()->create(['locale' => 'th']));
        $this->api('POST', '/api/v1/users', $token, headers: ['Accept-Language' => 'en'])
            ->assertJsonPath('message', 'คุณไม่มีสิทธิ์ทำรายการนี้');
    }

    public function test_every_rule_in_use_speaks_thai(): void
    {
        $admin = User::factory()->admin()->create(['locale' => 'th']);
        $token = $this->login($admin);
        $long = str_repeat('x', 300);

        $answers = [
            $this->api('POST', '/api/v1/users', $token),
            $this->api('POST', '/api/v1/users', $token, [
                'name' => $long, 'email' => 'x', 'password' => 'short',
                'timezone' => 'Mars/Base', 'locale' => 'xx', 'is_active' => 'maybe', 'is_admin' => 'maybe',
            ]),
            $this->api('POST', '/api/v1/users', $token, ['name' => 5, 'email' => $admin->email, 'password' => 5, 'timezone' => 5, 'locale' => 5]),
            $this->api('GET', '/api/v1/users?per_page=0&page=0', $token),
            $this->api('GET', '/api/v1/users?per_page=9999', $token),
            $this->api('GET', '/api/v1/users?per_page=x', $token),
            $this->api('GET', '/api/v1/users?pagination=x', $token),
            $this->api('GET', '/api/v1/users?cursor=x', $token),
            $this->postJson('/api/v1/auth/login', ['device_name' => $long], ['Accept-Language' => 'th']),
            $this->postJson('/api/v1/auth/reset-password', [], ['Accept-Language' => 'th']),
        ];

        foreach ($answers as $answer) {
            foreach (Arr::flatten($answer->assertStatus(422)->json('errors')) as $message) {
                $this->assertMatchesRegularExpression('/\p{Thai}/u', $message);
                $this->assertDoesNotMatchRegularExpression('/field|validation\.|[a-z]+_[a-z]+/', $message);
            }
        }
    }

    public function test_both_languages_have_the_same_texts(): void
    {
        $keys = fn (string $locale) => array_keys(Arr::dot(require lang_path("$locale/api.php")));

        $this->assertSame($keys('en'), $keys('th'));
    }
}
