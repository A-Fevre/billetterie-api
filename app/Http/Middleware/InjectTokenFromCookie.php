<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InjectTokenFromCookie
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->bearerToken() && $request->cookie('token')) {
            $request->headers->set('Authorization', 'Bearer '.$request->cookie('token'));
        }

        return $next($request);
    }
}
