<?php

namespace InternetGuru\LaravelCommon\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetPrevPage
{
    /**
     * @param  Request  $request
     * @return Response
     */
    public function handle($request, Closure $next)
    {
        // accept only GET requests
        if (! $request->isMethod('get')) {
            return $next($request);
        }

        // do not accept ajax requests
        if ($request->ajax()) {
            return $next($request);
        }

        // do not accept img requests
        if ($request->is('img/*')) {
            return $next($request);
        }

        // A background fetch such as the web app manifest is no page to return to
        if ($request->hasHeader('Sec-Fetch-Mode') && $request->header('Sec-Fetch-Mode') !== 'navigate') {
            return $next($request);
        }

        // Nor is a file, for a browser that does not send Sec-Fetch-Mode
        if (preg_match('/\.(?!html?$)[a-z0-9]+$/i', $request->path())) {
            return $next($request);
        }

        // save current and previous page to session
        if ($request->route() !== null) {
            $currentUrl = $request->url();

            // Don't track the same page multiple times in a row
            if (session()->get('currentPage') !== $currentUrl) {
                session()->put('prevPage', session()->get('currentPage'));
                session()->put('currentPage', $currentUrl);
            }
        }

        return $next($request);
    }
}
