<?php

namespace InternetGuru\LaravelCommon\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use InternetGuru\LaravelCommon\Support\HumanPass;
use InternetGuru\LaravelCommon\Support\SafeMode;
use InternetGuru\LaravelCommon\Support\Throttle;
use InternetGuru\LaravelCommon\Support\Turnstile;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/** Global rather than in the web group, so it answers before routing and nothing behind it can be probed. */
class HumanCheck
{
    public const PATH = 'human-check';

    private const TRIES_PER_MINUTE = 20;

    private const TOKEN_SECONDS = 300;

    // Cloudflare's test keys always give this token, which a real secret refuses
    private const TEST_TOKEN = 'XXXX.DUMMY.TOKEN.XXXX';

    public function __construct(private Turnstile $turnstile, private HumanPass $pass) {}

    /** @return SymfonyResponse */
    public function handle(Request $request, Closure $next)
    {
        if (! $this->isOn()) {
            return $next($request);
        }

        if ($request->isMethod('POST') && $request->is(self::PATH)) {
            return $this->verify($request);
        }

        if ($this->isExempt($request) || $this->pass->isValid($request)) {
            return $next($request);
        }

        return $this->refuse($request);
    }

    // Safe mode alone never closes a site that has no keys
    private function isOn(): bool
    {
        return config('ig-common.human_check.enabled')
            || (config('ig-common.human_check.in_safe_mode') && $this->turnstile->hasKeys() && SafeMode::active());
    }

    private function isExempt(Request $request): bool
    {
        // Browsers fetch the manifest without cookies
        $manifest = (string) config('ig-common.app_icons.manifest_path');
        $paths = [...(array) config('ig-common.human_check.except'), ltrim(str_replace('{locale}', '*', $manifest), '/')];

        return $request->is(array_filter($paths))
            || IpUtils::checkIp((string) $request->ip(), (array) config('ig-common.human_check.allow_ips'));
    }

    private function verify(Request $request): Response
    {
        $key = 'ig-human-check:tries:' . Throttle::guestAddress($request);
        if (RateLimiter::tooManyAttempts($key, self::TRIES_PER_MINUTE)) {
            return $this->plain(429);
        }
        RateLimiter::hit($key);

        $token = $request->input('token');
        if (! is_string($token) || $token === '' || strlen($token) > 2048) {
            return $this->plain(422);
        }

        $passed = $this->turnstile->verify($token, (string) $request->ip());
        if ($passed === null) {
            return $this->plain(503);
        }

        if (! $passed || ! $this->isFirstUse($token)) {
            return $this->plain(422);
        }

        $response = $this->plain(204);
        $response->headers->setCookie($this->pass->issue($request));

        return $response;
    }

    // Cloudflare may accept one token twice within seconds
    private function isFirstUse(string $token): bool
    {
        return $token === self::TEST_TOKEN
            || Cache::add('ig-human-check:token:' . hash('sha256', $token), true, self::TOKEN_SECONDS);
    }

    private function refuse(Request $request): Response
    {
        // Livewire answers 419 by offering to reload the page, which leads to the check
        if ($request->hasHeader('X-Livewire')) {
            return $this->plain(419);
        }

        if ($request->expectsJson()) {
            return $this->plain(403);
        }

        // Without keys nobody can pass, which is safer than a site believed to be protected
        if (! $this->turnstile->hasKeys() && Cache::add('ig-human-check:missing-keys', true, 3600)) {
            Log::error('The human check lets nobody in: set TURNSTILE_SITE_KEY and TURNSTILE_SECRET_KEY');
        }

        $locales = array_map('basename', glob(__DIR__ . '/../../../lang/*', GLOB_ONLYDIR) ?: []);
        $default = (string) config('app.locale');
        // The first one answers a browser that asks for none of them
        $locales = array_unique([in_array($default, $locales, true) ? $default : 'en', ...$locales]);

        return $this->guard(new Response(view('ig-common::human-check', [
            'locale' => $request->getPreferredLanguage(array_values($locales)),
            'siteKey' => $this->turnstile->siteKey(),
            'isReloadable' => $request->isMethodSafe(),
        ])->render(), 403));
    }

    private function plain(int $status): Response
    {
        return $this->guard(new Response('', $status));
    }

    private function guard(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');

        return $response;
    }
}
