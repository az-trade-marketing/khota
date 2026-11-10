<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** CLAUDE.md §10: X-Robots-Tag noindex on everything except the login page. */
class NoIndex
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        if (! $request->is('login')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
