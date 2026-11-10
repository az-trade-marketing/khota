<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** N6: HSTS + Permissions-Policy (mic only for home recordings on our origin). nosniff/frame/referrer come from the vhost. */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $r = $next($request);
        if ($request->secure()) {
            $r->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        $r->headers->set('Permissions-Policy', 'microphone=(self), camera=(), geolocation=(), payment=()');

        return $r;
    }
}
