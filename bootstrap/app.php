<?php

use App\Exceptions\ErrorRenderer;
use App\Http\Middleware\ApiVersion;
use App\Http\Middleware\ForceJson;
use App\Http\Middleware\SetLocale;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        apiPrefix: '',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend([SetLocale::class, ForceJson::class]);
        $middleware->alias(['version' => ApiVersion::class]);

        // The framework authenticates before it counts, so guesses with invented tokens are never counted.
        $middleware->priority([
            ApiVersion::class,
            ThrottleRequests::class,
            AuthenticatesRequests::class,
            SubstituteBindings::class,
            Authorize::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(new ErrorRenderer);
    })->create();
