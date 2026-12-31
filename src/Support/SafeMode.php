<?php

namespace InternetGuru\LaravelCommon\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use RuntimeException;

// Under an attack the application keeps serving its users while everything open to strangers gets stricter
class SafeMode
{
    public static function active(): bool
    {
        return self::isConfigured() || self::isSwitchedOn();
    }

    public static function isConfigured(): bool
    {
        return (bool) config('ig-common.safe.enabled');
    }

    public static function isSwitchedOn(): bool
    {
        $until = self::readSwitch();

        return $until !== null && ($until === 0 || $until > now()->getTimestamp());
    }

    /** When the switch turns itself off; null when it is off or has no end. */
    public static function until(): ?CarbonInterface
    {
        $until = self::isSwitchedOn() ? self::readSwitch() : null;

        return $until ? Carbon::createFromTimestamp($until, config('app.timezone')) : null;
    }

    public static function switchOn(?CarbonInterface $until = null): void
    {
        // Renamed into place, so that a request never reads a half-written switch
        $temporary = self::path() . '.' . getmypid();
        if (@file_put_contents($temporary, (string) ($until?->getTimestamp() ?? 0)) === false || ! @rename($temporary, self::path())) {
            throw new RuntimeException('Cannot write the safe mode switch ' . self::path());
        }
    }

    public static function switchOff(): void
    {
        if (is_file(self::path()) && ! @unlink(self::path())) {
            throw new RuntimeException('Cannot delete the safe mode switch ' . self::path());
        }
    }

    // A file like that of `artisan down`, as read-only mode refuses database writes. Beside the cache's `data`, where every
    // application's git ignores it and clearing the cache leaves it alone
    public static function path(): string
    {
        // Tests share the storage with the running application, whose switch must not change them
        return storage_path('framework/cache/ig-safe' . (app()->runningUnitTests() ? '-testing' : ''));
    }

    private static function readSwitch(): ?int
    {
        $content = is_file(self::path()) ? @file_get_contents(self::path()) : false;

        return $content === false ? null : (int) $content;
    }
}
