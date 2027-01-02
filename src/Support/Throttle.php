<?php

namespace InternetGuru\LaravelCommon\Support;

use Closure;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\IpUtils;

// Request budgets per account, per address for a guest, or shared by everyone; see ig-common.throttle
class Throttle
{
    public const READ = 'read';

    public const WRITE = 'write';

    public const MODES = ['log', 'enforce', 'off'];

    /** The limits per minute when the configuration lacks them. */
    public const DEFAULTS = [
        self::READ => ['guest' => 120, 'user' => 120],
        self::WRITE => ['guest' => 60, 'user' => 60],
    ];

    /** What a real visitor needs per minute, which safe mode never goes below. */
    private const FLOORS = [self::READ => 60, self::WRITE => 30];

    /** @var (Closure(Request, string): bool)|null */
    private static ?Closure $exemption = null;

    /**
     * @param  (Closure(Request, string): bool)|null  $exemption  given the request and the budget name
     */
    public static function exemptUsing(?Closure $exemption): void
    {
        self::$exemption = $exemption;
    }

    // A named budget may enforce while read and write only log, so a strict limit needs no calibration; a global off still stops all
    public static function mode(?string $budget = null): string
    {
        $global = config('ig-common.throttle.mode');
        $mode = $global !== 'off' && $budget !== null && ! self::isGlobal($budget)
            ? config("ig-common.throttle.budgets.$budget.mode", $global)
            : $global;

        if (! in_array($mode, self::MODES, true)) {
            throw new InvalidArgumentException(sprintf(
                'Unknown throttle mode %s in ig-common.throttle%s; use one of: %s.',
                json_encode($mode),
                $budget === null ? '' : " (budget $budget)",
                implode(', ', self::MODES),
            ));
        }

        return $mode === 'log' && SafeMode::active() ? 'enforce' : $mode;
    }

    // Counts one attempt; true only once the budget is spent and enforced
    public static function exceeded(string $budget, ?Request $request = null): bool
    {
        $request ??= request();
        [$limit, $seconds] = self::limit($budget, $request);
        $mode = self::mode($budget);

        if ($mode === 'off' || self::isExempt($request, $budget)) {
            return false;
        }

        $key = self::key($budget, $request);
        if (RateLimiter::tooManyAttempts($key, $limit)) {
            self::report($budget, $mode, $key, $request);

            return $mode === 'enforce';
        }
        RateLimiter::hit($key, $seconds);

        return false;
    }

    // Records an attempt whatever the budget has left, for code that counts only some of them, such as failures
    public static function hit(string $budget, ?Request $request = null): void
    {
        $request ??= request();
        [$limit, $seconds] = self::limit($budget, $request);
        $mode = self::mode($budget);

        if ($mode === 'off' || self::isExempt($request, $budget)) {
            return;
        }

        $key = self::key($budget, $request);
        if (self::increment($key, $seconds) >= $limit) {
            self::report($budget, $mode, $key, $request);
        }
    }

    // Counts nothing; true once the budget is spent and enforced
    public static function isSpent(string $budget, ?Request $request = null): bool
    {
        $request ??= request();
        [$limit] = self::limit($budget, $request);

        return self::mode($budget) === 'enforce'
            && ! self::isExempt($request, $budget)
            && RateLimiter::tooManyAttempts(self::key($budget, $request), $limit);
    }

    /**
     * @throws ThrottleRequestsException once the budget is spent and enforced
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
     * @return list<string> read or write, then every named budget listing the request's route
     */
    public static function budgetsFor(Request $request): array
    {
        $budgets = [self::isWrite($request) ? self::WRITE : self::READ];

        foreach ((array) config('ig-common.throttle.budgets', []) as $name => $budget) {
            if (self::isGlobal((string) $name)) {
                throw new InvalidArgumentException("The throttle budget name [$name] is taken by the global budget.");
            }
            $routes = array_values(array_filter((array) ($budget['routes'] ?? []), 'is_string'));
            if ($routes !== [] && $request->routeIs(...$routes)) {
                $budgets[] = (string) $name;
            }
        }

        return $budgets;
    }

    // Only a POST to Livewire's update route is a Livewire request; a header and a field anyone can send are not enough
    public static function isLivewireUpdate(Request $request): bool
    {
        return $request->isMethod('post') && $request->routeIs('*livewire.update');
    }

    public static function isWatchCheck(Request $request): bool
    {
        if (! self::isLivewireUpdate($request) || ! WatchRequest::is($request)) {
            return false;
        }

        foreach ((array) $request->input('components', []) as $component) {
            if (! empty($component['updates'] ?? null)) {
                return false;
            }
        }

        return true;
    }

    // A Livewire request that only syncs typed values is reading; a click calls an action
    private static function isWrite(Request $request): bool
    {
        if ($request->isMethodSafe()) {
            return false;
        }
        if (! self::isLivewireUpdate($request)) {
            return true;
        }

        return array_diff(WatchRequest::calledMethods($request), WatchRequest::METHODS) !== [];
    }

    private static function isShared(string $budget): bool
    {
        return ! self::isGlobal($budget) && config("ig-common.throttle.budgets.$budget.scope") === 'shared';
    }

    private static function isGlobal(string $budget): bool
    {
        return $budget === self::READ || $budget === self::WRITE;
    }

    /**
     * @return array{int, int} the attempts allowed and the seconds they are counted over
     */
    private static function limit(string $budget, Request $request): array
    {
        if (self::isGlobal($budget)) {
            $who = $request->user() ? 'user' : 'guest';

            $limit = (int) config("ig-common.throttle.$budget.$who", self::DEFAULTS[$budget][$who]);

            return [self::tighten($limit, (int) config("ig-common.throttle.$budget.floor", self::FLOORS[$budget])), 60];
        }

        $config = config("ig-common.throttle.budgets.$budget");
        if (! is_array($config) || ! isset($config['limit'])) {
            throw new InvalidArgumentException("Unknown throttle budget [$budget]; declare it in ig-common.throttle.budgets.");
        }

        return [self::tighten((int) $config['limit'], (int) ($config['floor'] ?? 0)), (int) ($config['per'] ?? 60)];
    }

    private static function tighten(int $limit, int $floor): int
    {
        return SafeMode::active() ? min($limit, max((int) ceil($limit / 2), $floor)) : $limit;
    }

    private static function isExempt(Request $request, string $budget): bool
    {
        return self::$exemption !== null && (self::$exemption)($request, $budget);
    }

    // Under a lock where the store has one, because the file cache loses parallel hits
    public static function increment(string $key, int $seconds): int
    {
        $store = Cache::store(config('cache.limiter'))->getStore();
        $hit = fn (): int => RateLimiter::hit($key, $seconds);

        if (! $store instanceof LockProvider) {
            return $hit();
        }

        try {
            return $store->lock("$key:lock", 10)->block(5, $hit);
        } catch (LockTimeoutException) {
            // A flood must not turn into server errors; a hit lost in parallel is the lesser harm
            return $hit();
        }
    }

    private static function key(string $budget, Request $request): string
    {
        if (self::isShared($budget)) {
            return "ig-throttle:$budget:shared";
        }

        return "ig-throttle:$budget:" . self::visitor($request);
    }

    public static function visitor(Request $request): string
    {
        $user = $request->user();

        return $user !== null
            ? 'user:' . auth()->getDefaultDriver() . ':' . $user->getAuthIdentifier()
            : 'ip:' . self::guestAddress($request);
    }

    // One IPv6 connection holds a whole /64 network, so a guest could otherwise take a fresh address for every request
    public static function guestAddress(Request $request): string
    {
        $ip = (string) $request->ip();

        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false
            ? $ip
            : IpUtils::anonymize($ip, v4Bytes: 0, v6Bytes: 8);
    }

    // Once per window and counter, so a flood of refused requests is one line, not thousands
    private static function report(string $budget, string $mode, string $key, Request $request): void
    {
        if (! Cache::store(config('cache.limiter'))->add("$key:reported", true, max(1, RateLimiter::availableIn($key)))) {
            return;
        }

        Log::warning('Request throttled', [
            'budget' => $budget,
            'mode' => $mode,
            'route' => $request->route()?->getName(),
        ]);

        if (self::isShared($budget)) {
            AttackSignals::sharedLimitSpent($budget);
        } elseif ($mode === 'enforce') {
            AttackSignals::visitorBlocked($request);
        }
    }
}
