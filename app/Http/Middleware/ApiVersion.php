<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/** Announces the end of a version with Deprecation (RFC 9745) and Sunset (RFC 8594), and closes it on that day. */
class ApiVersion
{
    public function handle(Request $request, Closure $next, string $version): Response
    {
        $config = config("api.versions.$version");
        $deprecated = Carbon::make($config['deprecated_at'] ?? null);
        $sunset = Carbon::make($config['sunset_at'] ?? null);

        abort_if($sunset?->isPast() ?? false, 410, __('api.version_gone', [
            'version' => $version, 'successor' => $config['successor'] ?? '-',
        ]));

        $response = $next($request);

        if ($deprecated) {
            $response->headers->set('Deprecation', '@'.$deprecated->timestamp);
        }
        if ($sunset) {
            $response->headers->set('Sunset', $sunset->utc()->toRfc7231String());
        }
        if (($deprecated || $sunset) && isset($config['successor'])) {
            $response->headers->set('Link', '<'.url('api/'.$config['successor']).'>; rel="successor-version"');
        }

        return $response;
    }
}
