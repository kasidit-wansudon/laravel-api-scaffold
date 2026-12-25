<?php

namespace Tests\Feature;

use App\Jobs\SendPasswordResetLink;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function requestLink(User $user): string
    {
        Notification::fake();
        $this->postJson('/api/v1/auth/forgot-password', ['email' => strtoupper($user->email)])->assertStatus(202);

        return Notification::sent($user, ResetPassword::class)->sole()->token;
    }

    public function test_reset_changes_the_password_and_ends_all_sessions(): void
    {
        $user = User::factory()->create();
        $stolen = $this->login($user);
        $input = ['email' => strtoupper($user->email), 'token' => $this->requestLink($user), 'password' => 'a new password'];

        $this->postJson('/api/v1/auth/reset-password', $input)->assertOk();

        $this->api('GET', '/api/v1/auth/me', $stolen)->assertStatus(401);
        $this->login($user, 'a new password');
        $this->postJson('/api/v1/auth/reset-password', $input)->assertStatus(422);
    }

    public function test_the_link_expires_and_belongs_to_one_address(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $token = $this->requestLink($user);
        $reset = fn (string $email) => $this->postJson('/api/v1/auth/reset-password', ['email' => $email, 'token' => $token, 'password' => 'a new password']);

        $foreign = $reset($other->email)->assertStatus(422);
        $unknown = $reset('nobody@example.com')->assertStatus(422);
        $this->assertSame($foreign->getContent(), $unknown->getContent());

        $this->travel(61)->minutes();
        $reset($user->email)->assertStatus(422)->assertJsonPath('errors.token.0', 'The link is invalid or has expired.');
    }

    public function test_the_request_does_not_tell_whether_the_address_exists(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email]);
        $unknown = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nobody@example.com']);

        $this->assertSame($known->getContent(), $unknown->getContent());
        // The work that differs, and takes different time, is left to the queue.
        Queue::assertPushed(SendPasswordResetLink::class, 2);
        $this->assertDatabaseEmpty('password_reset_tokens');
    }

    public function test_disabled_accounts_get_no_mail(): void
    {
        Notification::fake();
        $user = User::factory()->create(['is_active' => false]);

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertStatus(202);

        Notification::assertNothingSent();
    }

    public function test_the_mail_speaks_the_language_of_the_user_and_links_to_the_frontend(): void
    {
        config(['api.password_reset_url' => 'https://app.example.com/reset']);
        $user = User::factory()->create(['locale' => 'th', 'email' => 'ann+shop@example.com']);

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertStatus(202);

        $mail = app('mailer')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('ตั้งรหัสผ่านใหม่', $mail->getSubject());
        $this->assertStringContainsString('ลิงก์นี้ใช้ได้ภายใน 60 นาที', $mail->getTextBody());
        $this->assertMatchesRegularExpression('~https://app\.example\.com/reset\?token=\w{64}&email=ann%2Bshop%40example\.com~', $mail->getTextBody());
        $this->assertStringNotContainsString('trouble clicking', $mail->getHtmlBody());
    }
}
