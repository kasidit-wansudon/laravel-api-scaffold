<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceJson
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        // PHP reads a broken body as an empty one, and the client is told that every field is missing.
        if ($request->isJson() && $request->getContent() !== '' && ! json_validate($request->getContent())) {
            abort(400, __('api.malformed_json'));
        }

        // No database keeps such text and no JSON can carry it back.
        $input = $request->input();
        array_walk_recursive($input, fn (mixed $value) => abort_if(
            is_string($value) && (str_contains($value, "\0") || ! mb_check_encoding($value, 'UTF-8')), 400, __('api.malformed_text'),
        ));

        return $next($request);
    }
}
