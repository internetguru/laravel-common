<?php

namespace InternetGuru\LaravelCommon\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Marks a request the browser makes by itself, such as the web app manifest,
 * as a prefetch, so the session does not remember it as the previous URL.
 */
class KeepOutOfHistory
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Sec-Purpose', 'prefetch');

        return $next($request);
    }
}
