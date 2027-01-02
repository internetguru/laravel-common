<?php

namespace InternetGuru\LaravelCommon\Support;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;

// Signs of an attack, counted while visitors are served; enough of them turn safe mode on, see ig-common.safe.auto
class AttackSignals
{
    /** How long safe mode stays on, and how long after that start nothing else turns it on. */
    private const SAFE_SECONDS = 3600;

    private const SPENT_LIMITS = 2;

    private const SPENT_LIMITS_SECONDS = 3600;

    private const WINDOW_SECONDS = 600;

    private const BLOCKED_VISITORS = 100;

    private const RECAPTCHA_CHECKS = 50;

    /** A limit of all visitors together ran out. */
    public static function sharedLimitSpent(string $budget): void
    {
        if (! self::counts()) {
            return;
        }

        self::cache()->put(self::spentKey($budget), true, self::SPENT_LIMITS_SECONDS);
        $spent = array_values(array_filter(
            array_map(strval(...), array_keys((array) config('ig-common.throttle.budgets', []))),
            fn (string $name): bool => self::cache()->has(self::spentKey($name)),
        ));
        if (count(array_filter($spent, fn (string $name): bool => ! self::isPartOfAnother($name, $spent))) >= self::SPENT_LIMITS) {
            self::turnOn('shared-limits', ['limits' => $spent]);
        }
    }

    /** A limit refused this visitor, who counts once however often that happens. */
    public static function visitorBlocked(Request $request): void
    {
        if (! self::counts() || ! self::isFirst('visitor', $request)) {
            return;
        }

        $visitors = Throttle::increment(self::windowKey('visitors'), self::WINDOW_SECONDS);
        if ($visitors > self::BLOCKED_VISITORS) {
            self::turnOn('blocked-visitors', ['visitors' => $visitors]);
        }
    }

    /** Called by laravel-recaptchav3; only a visitor's first check counts, or one could turn safe mode on alone. */
    public static function recaptchaChecked(bool $refused): void
    {
        if (! self::counts() || ! self::isFirst('recaptcha-visitor', request())) {
            return;
        }

        $checks = Throttle::increment(self::windowKey('recaptcha-checks'), self::WINDOW_SECONDS);
        if (! $refused) {
            return;
        }
        $refusals = Throttle::increment(self::windowKey('recaptcha-refusals'), self::WINDOW_SECONDS);
        if ($checks >= self::RECAPTCHA_CHECKS && $refusals * 2 > $checks) {
            self::turnOn('recaptcha', ['checks' => $checks, 'refused' => $refusals]);
        }
    }

    /**
     * One wave of sign-in codes spends both pin-login-sent and pin-login-sent-new, which is a single sign
     *
     * @param  list<string>  $names
     */
    private static function isPartOfAnother(string $name, array $names): bool
    {
        return array_any($names, fn (string $other): bool => str_starts_with($name, "$other-"));
    }

    private static function isFirst(string $kind, Request $request): bool
    {
        return self::cache()->add(self::windowKey("$kind:" . Throttle::visitor($request)), true, self::WINDOW_SECONDS);
    }

    /** @param  array<string, mixed>  $context */
    private static function turnOn(string $reason, array $context): void
    {
        // Safe mode that is already on may be a person's, whose end must not change
        $mode = self::mode();
        if (SafeMode::active() || ! self::cache()->add("ig-safe:triggered:$mode", true, self::SAFE_SECONDS)) {
            return;
        }

        if ($mode === 'log') {
            Log::warning('Safe mode would have turned on', ['reason' => $reason, ...$context]);

            return;
        }

        try {
            SafeMode::switchOn(now()->addSeconds(self::SAFE_SECONDS), ['reason' => $reason, ...$context]);
        } catch (RuntimeException $e) {
            // The visitor whose request happened to be the last sign must still be served
            report($e);
        }
    }

    // Safe mode halves the limits and raises the score, so what it refuses says nothing about the attack
    private static function counts(): bool
    {
        return self::mode() !== 'off' && ! SafeMode::active();
    }

    // YAML turns a bare `on` or `off` into a boolean on its way to .env
    private static function mode(): string
    {
        $auto = config('ig-common.safe.auto');

        return match (is_string($auto) ? strtolower($auto) : $auto) {
            'on', true => 'on',
            'off', false => 'off',
            default => 'log',
        };
    }

    private static function spentKey(string $budget): string
    {
        return "ig-safe:spent:$budget";
    }

    private static function windowKey(string $name): string
    {
        return 'ig-safe:' . intdiv(now()->getTimestamp(), self::WINDOW_SECONDS) . ":$name";
    }

    private static function cache(): Repository
    {
        return Cache::store(config('cache.limiter'));
    }
}
