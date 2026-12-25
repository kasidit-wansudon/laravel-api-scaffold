<?php

use App\Http\Controllers\Api\V1;
use App\Http\Controllers\Api\V2;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

// Without a rate limit: the limits are kept in the cache, which may be the thing that is broken.
Route::get('health', HealthController::class);

$version = fn (string $name, string $auth, string $users) => Route::prefix("api/$name")
    ->name("$name.")
    ->middleware(["version:$name", 'throttle:api'])
    ->group(function () use ($auth, $users) {
        Route::get('ping', fn () => response()->json(['success' => true, 'data' => 'pong']))->name('ping');

        Route::controller($auth)->prefix('auth')->name('auth.')->group(function () {
            Route::middleware('throttle:credentials')->group(function () {
                Route::post('login', 'login')->name('login');
                Route::post('forgot-password', 'forgotPassword')->name('forgot');
                Route::post('reset-password', 'resetPassword')->name('reset');
            });
            Route::middleware('auth:sanctum')->group(function () {
                Route::post('refresh', 'refresh')->name('refresh');
                Route::post('logout', 'logout')->name('logout');
                Route::get('me', 'me')->name('me');
            });
        });

        Route::middleware('auth:sanctum')->group(function () use ($users) {
            Route::apiResource('users', $users)->only('index', 'show');
            Route::apiResource('users', $users)->except('index', 'show')->middleware('can:manage-users');
        });
    });

$version('v1', V1\AuthController::class, V1\UserController::class);
$version('v2', V2\AuthController::class, V2\UserController::class);
