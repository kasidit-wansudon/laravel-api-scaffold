<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken as SanctumToken;

/**
 * A token opens the API for a short time and can be exchanged for a new one until its session ends.
 * The end of the session is set by the login and never moves.
 */
class PersonalAccessToken extends SanctumToken
{
    protected $casts = [
        'abilities' => 'json',
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
        'session_expires_at' => 'datetime',
    ];

    /** PostgreSQL answers an id that is too long for the column with an error, and the client would get a 500. */
    public static function findToken($token): ?static
    {
        return preg_match('/^\d{19,}\|/', $token) ? null : parent::findToken($token);
    }

    public static function issue(User $user, string $device, ?DateTimeInterface $sessionEnd = null): NewAccessToken
    {
        $sessionEnd ??= now()->addDays(config('api.tokens.session_days'));
        $expires = now()->addMinutes(config('api.tokens.ttl_minutes'));

        $new = $user->createToken($device, ['*'], $expires->min($sessionEnd));
        $new->accessToken->forceFill(['session_expires_at' => $sessionEnd])->save();

        return $new;
    }

    /**
     * Deleting the old row decides who wins when the same token is exchanged twice at once. The lock on the user
     * comes first: who ends all sessions writes the user before he deletes the tokens, so he does not miss the new one.
     */
    public function rotate(): NewAccessToken
    {
        return DB::transaction(function () {
            User::whereKey($this->tokenable_id)->lockForUpdate()->first();

            if (static::whereKey($this->getKey())->delete() === 0) {
                throw new AuthenticationException;
            }

            return static::issue($this->tokenable, $this->name, $this->session_expires_at);
        });
    }

    public function canBeRefreshed(): bool
    {
        return (bool) $this->session_expires_at?->isFuture();
    }
}
