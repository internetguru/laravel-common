<?php

namespace InternetGuru\LaravelCommon\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

/** The cookie a browser gets for passing the human check, bound to the site and the browser. */
class HumanPass
{
    public const COOKIE = 'ig_human';

    // Applications can share an APP_KEY, so another value encrypted with it must not pass for this one
    private const PURPOSE = 'ig-human-pass';

    public function issue(Request $request): Cookie
    {
        $expires = now()->addMinutes($this->minutes())->getTimestamp();
        $value = Crypt::encryptString((string) json_encode([
            'purpose' => self::PURPOSE,
            'id' => Str::random(32),
            'expires' => $expires,
            'browser' => $this->browser($request),
        ]));

        // Kept longer than it is valid, for the grace of a page already open
        return Cookie::create(self::COOKIE, $value, $expires + $this->minutes() * 60, '/', null, $request->isSecure(), true, false, Cookie::SAMESITE_LAX);
    }

    public function isValid(Request $request): bool
    {
        $pass = $this->read($request);
        if ($pass === null || ! hash_equals($this->browser($request), (string) ($pass['browser'] ?? ''))) {
            return false;
        }

        // A page opened in time keeps working, so nobody loses a form they are filling in
        $grace = $request->isMethodSafe() ? 0 : $this->minutes() * 60;
        if (now()->getTimestamp() >= (int) ($pass['expires'] ?? 0) + $grace) {
            return false;
        }

        return $this->isWithinLimit((string) ($pass['id'] ?? ''));
    }

    // Keeps many bots from sharing the pass of one solved check
    private function isWithinLimit(string $id): bool
    {
        $key = "ig-human-check:pass:$id";
        if (RateLimiter::tooManyAttempts($key, (int) config('ig-common.human_check.requests_per_minute') ?: 300)) {
            return false;
        }
        RateLimiter::hit($key);

        return true;
    }

    /** @return array<string, mixed>|null */
    private function read(Request $request): ?array
    {
        $cookie = $request->cookies->get(self::COOKIE);
        if (! is_string($cookie) || $cookie === '') {
            return null;
        }

        try {
            $pass = json_decode(Crypt::decryptString($cookie), true);
        } catch (DecryptException) {
            return null;
        }

        return is_array($pass) && ($pass['purpose'] ?? null) === self::PURPOSE ? $pass : null;
    }

    private function browser(Request $request): string
    {
        return hash('sha256', $request->getHost() . "\n" . $request->userAgent());
    }

    private function minutes(): int
    {
        return (int) config('ig-common.human_check.minutes') ?: 1440;
    }
}
