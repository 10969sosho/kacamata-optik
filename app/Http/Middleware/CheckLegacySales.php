<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckLegacySales
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.legacy_sales')) {
            abort_if($request->routeIs('login.otp*', 'portal.*', 'transactions.*', 'pos.*', 'reports.*', 'promotions.*', 'items.*', 'frames.*', 'lenses.*', 'categories.*'), 404);
        }

        return $next($request);
    }
}
