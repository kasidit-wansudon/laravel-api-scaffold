<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

use function Laravel\Prompts\password;

Artisan::command('make:admin {email} {--name=Admin}', function () {
    $user = User::firstOrNew(['email' => Str::lower($this->argument('email'))], ['name' => $this->option('name')]);
    $user->password = password('Password', validate: ['required', 'min:8']);
    $user->is_admin = $user->is_active = true;
    $user->save();
    $user->tokens()->delete();

    $this->info("$user->email is an administrator.");
})->purpose('Create an administrator, or give an existing user the rights and a new password');

// Rows of sessions that can no longer be refreshed.
Schedule::command('sanctum:prune-expired', ['--hours' => config('api.tokens.session_days') * 24])->daily();
Schedule::command('auth:clear-resets')->everyFifteenMinutes();
