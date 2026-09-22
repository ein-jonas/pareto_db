<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery as Middleware;
use Illuminate\Http\Request;

class PreventRequestForgery extends Middleware
{
    public function handle($request, Closure $next): mixed
    {
        if ($request instanceof Request
            && ($request->bearerToken() !== null || $request->hasHeader('X-Datahort-Grant'))) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }
}
