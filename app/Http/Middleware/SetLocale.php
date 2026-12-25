<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Language of the messages from Accept-Language. After the login the language of the user counts, see AppServiceProvider. */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale($request->getPreferredLanguage(config('api.locales')));

        return $next($request)->setVary('Accept-Language', false);
    }
}
