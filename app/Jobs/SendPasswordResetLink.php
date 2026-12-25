<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Password;

class SendPasswordResetLink implements ShouldQueue
{
    use Queueable;

    public function __construct(private string $email) {}

    public function handle(): void
    {
        Password::sendResetLink(['email' => $this->email, 'is_active' => true]);
    }
}
