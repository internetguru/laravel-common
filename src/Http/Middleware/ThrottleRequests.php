<?php

namespace InternetGuru\LaravelCommon\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use InternetGuru\LaravelCommon\Support\Throttle;
use InternetGuru\LaravelCommon\Support\WatchRequest;

class ThrottleRequests
{
    public function handle(Request $request, Closure $next): mixed
    {
        if (Throttle::mode() === 'off' || $this->isExcepted($request) || $this->isWatchCheck($request)) {
            return $next($request);
        }

        foreach (Throttle::budgetsFor($request) as $budget) {
            Throttle::spend($budget, $request);
        }

        return $next($request);
    }

    private function isExcepted(Request $request): bool
    {
        $except = array_values(array_filter((array) config('ig-common.throttle.except', []), 'is_string'));

        return $except !== [] && ($request->routeIs(...$except) || $request->is(...$except));
    }

    // Every open page checks for changes on its own, so the checks are no one's doing
    private function isWatchCheck(Request $request): bool
    {
        return $request->hasHeader('X-Livewire') && WatchRequest::is($request);
    }
}
