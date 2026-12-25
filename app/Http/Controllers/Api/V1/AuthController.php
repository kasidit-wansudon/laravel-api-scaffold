<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Jobs\SendPasswordResetLink;
use App\Models\PersonalAccessToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\NewAccessToken;

class AuthController extends Controller
{
    protected string $resource = UserResource::class;

    public function login(Request $request): JsonResponse
    {
        $input = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['string', 'max:100'],
        ]);

        $user = User::firstWhere('email', Str::lower($input['email']));

        // An unknown address costs as much time as a wrong password.
        $known = Hash::check($input['password'], $user->password ?? self::unknownUserHash());

        if (! $user || ! $known || ! $user->is_active) {
            return $this->error(__('api.credentials'), 401);
        }

        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();

        return $this->token(PersonalAccessToken::issue($user, $input['device_name'] ?? 'api'));
    }

    public function refresh(Request $request): JsonResponse
    {
        return $this->token($request->user()->currentAccessToken()->rotate());
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->success();
    }

    public function me(Request $request): JsonResponse
    {
        return $this->success(new $this->resource($request->user()));
    }

    /** Says the same, and takes the same time, for known and unknown addresses. */
    public function forgotPassword(Request $request): JsonResponse
    {
        $input = $request->validate(['email' => ['required', 'string', 'email']]);

        SendPasswordResetLink::dispatch(Str::lower($input['email']));

        return $this->success(['message' => __('api.reset_requested')], 202);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $input = $request->validate([
            'email' => ['required', 'string', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8'],
        ]);
        $input['email'] = Str::lower($input['email']);

        $status = Password::reset($input, function (User $user, string $password) {
            $user->update(['password' => $password]);
            $user->tokens()->delete(); // whoever knew the old password is out
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['token' => __('api.reset_failed')]);
        }

        return $this->success();
    }

    private function token(NewAccessToken $new): JsonResponse
    {
        return $this->success([
            'token' => $new->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $new->accessToken->expires_at,
            'session_expires_at' => $new->accessToken->session_expires_at,
        ]);
    }

    private static function unknownUserHash(): string
    {
        static $hash;

        return $hash ??= Hash::make(Str::random());
    }
}
