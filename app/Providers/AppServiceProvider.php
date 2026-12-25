<?php

namespace App\Providers;

use App\Models\PersonalAccessToken;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Sanctum\Events\TokenAuthenticated;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->tokens();
        $this->rateLimits();

        Gate::define('manage-users', fn (User $user) => $user->is_admin);

        // PostgreSQL answers a number that does not fit with an error, not with "not found".
        Route::pattern('user', '[0-9]{1,18}');

        ResetPassword::createUrlUsing(fn (User $user, string $token) => config('api.password_reset_url')
            .'?'.http_build_query(['token' => $token, 'email' => $user->email]));
    }

    private function tokens(): void
    {
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        // An expired token still opens one door: the exchange for a new one.
        Sanctum::authenticateAccessTokensUsing(fn (PersonalAccessToken $token, bool $valid) => $token->tokenable?->is_active
            && ($valid || (request()->routeIs('*.auth.refresh') && $token->canBeRefreshed())));

        Event::listen(TokenAuthenticated::class, function (TokenAuthenticated $event) {
            app()->setLocale($event->token->tokenable->locale);
        });
    }

    private function rateLimits(): void
    {
        RateLimiter::for('api', function (Request $request) {
            $user = $request->user('sanctum');

            return $user
                ? Limit::perMinute(config('api.rate_limits.user'))->by("user:$user->id")
                : Limit::perMinute(config('api.rate_limits.guest'))->by('ip:'.$request->ip());
        });

        // Login and password reset. Per account and address, so that nobody can lock out somebody else.
        RateLimiter::for('credentials', function (Request $request) {
            $email = is_string($request->input('email')) ? Str::lower($request->input('email')) : '';

            return [
                Limit::perMinute(config('api.rate_limits.credentials_per_account'))->by("account:$email:".$request->ip()),
                Limit::perMinute(config('api.rate_limits.credentials_per_ip'))->by('ip:'.$request->ip()),
            ];
        });
    }
}
