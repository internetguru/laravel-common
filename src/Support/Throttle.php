<?php

namespace InternetGuru\LaravelCommon\Support;

use Closure;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;

/**
 * Request budgets counted per account, or per address for a guest: `read` and `write`
 * for every request, and the named ones an application declares in `ig-common.throttle.budgets`.
 */
class Throttle
{
    public const READ = 'read';

    public const WRITE = 'write';

    public const MODES = ['log', 'enforce', 'off'];

    /** @var (Closure(Request, string): bool)|null */
    private static ?Closure $exemption = null;

    /**
     * Decide which requests a budget does not count, e.g. staff for a lookup budget.
     *
     * @param  (Closure(Request, string): bool)|null  $exemption  given the request and the budget name
     */
    public static function exemptUsing(?Closure $exemption): void
    {
        self::$exemption = $exemption;
    }

    public static function mode(): string
    {
        $mode = config('ig-common.throttle.mode', 'log');

        return in_array($mode, self::MODES, true) ? $mode : 'log';
    }

    /**
     * Spend one attempt from the budget, and tell whether it is used up and enforced.
     */
    public static function exceeded(string $budget, ?Request $request = null): bool
    {
        $request ??= request();
        [$limit, $seconds] = self::limit($budget, $request);

        if (self::mode() === 'off' || self::isExempt($request, $budget)) {
            return false;
        }

        $key = self::key($budget, $request);
        if (RateLimiter::tooManyAttempts($key, $limit)) {
            self::report($budget, $key, $request);

            return self::mode() === 'enforce';
        }
        RateLimiter::hit($key, $seconds);

        return false;
    }

    /**
     * Spend one attempt from the budget, and refuse the request with a 429 once it is used up and enforced.
     *
     * @throws ThrottleRequestsException
     */
    public static function spend(string $budget, ?Request $request = null): void
    {
        $request ??= request();
        if (! self::exceeded($budget, $request)) {
            return;
        }

        throw new ThrottleRequestsException(
            __('ig-common::errors.ratelimit'),
            headers: ['Retry-After' => max(1, RateLimiter::availableIn(self::key($budget, $request)))],
        );
    }

    /**
     * The budgets a request spends from: `read` or `write`, and every named budget listing its route.
     *
     * @return list<string>
     */
    public static function budgetsFor(Request $request): array
    {
        $budgets = [self::isWrite($request) ? self::WRITE : self::READ];

        foreach ((array) config('ig-common.throttle.budgets', []) as $name => $budget) {
            $routes = array_values(array_filter((array) ($budget['routes'] ?? []), 'is_string'));
            if ($routes !== [] && $request->routeIs(...$routes)) {
                $budgets[] = (string) $name;
            }
        }

        return $budgets;
    }

    // A Livewire request that only syncs typed values is reading; a click calls an action
    private static function isWrite(Request $request): bool
    {
        if ($request->isMethodSafe()) {
            return false;
        }
        if (! $request->hasHeader('X-Livewire')) {
            return true;
        }

        return array_diff(WatchRequest::calledMethods($request), WatchRequest::METHODS) !== [];
    }

    /**
     * @return array{int, int} the attempts allowed and the seconds they are counted over
     */
    private static function limit(string $budget, Request $request): array
    {
        if ($budget === self::READ || $budget === self::WRITE) {
            $who = $request->user() ? 'user' : 'guest';

            return [(int) config("ig-common.throttle.$budget.$who", 60), 60];
        }

        $config = config("ig-common.throttle.budgets.$budget");
        if (! is_array($config) || ! isset($config['limit'])) {
            throw new InvalidArgumentException("Unknown throttle budget [$budget]; declare it in ig-common.throttle.budgets.");
        }

        return [(int) $config['limit'], (int) ($config['per'] ?? 60)];
    }

    private static function isExempt(Request $request, string $budget): bool
    {
        return self::$exemption !== null && (self::$exemption)($request, $budget);
    }

    private static function key(string $budget, Request $request): string
    {
        $who = $request->user()?->getAuthIdentifier();

        return "ig-throttle:$budget:" . ($who !== null ? "user:$who" : 'ip:' . $request->ip());
    }

    // Once per window and counter, so a flood of refused requests is one line, not thousands
    private static function report(string $budget, string $key, Request $request): void
    {
        if (! Cache::add("$key:reported", true, max(1, RateLimiter::availableIn($key)))) {
            return;
        }

        Log::warning('Request throttled', [
            'budget' => $budget,
            'mode' => self::mode(),
            'route' => $request->route()?->getName(),
        ]);
    }
}
