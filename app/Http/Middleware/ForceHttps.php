<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** 301 to https for the project hosts (OLS ignores .htaccess HTTPS conditions). Off in tests. */
class ForceHttps
{
    public function handle(Request $request, Closure $next)
    {
        if (! app()->environment('testing') && ! $request->secure()
            && in_array($request->getHost(), ['khota.app', 'www.khota.app', 'test.khota.app'], true)) {
            return redirect()->secure($request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
