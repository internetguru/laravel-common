<?php

namespace InternetGuru\LaravelCommon\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use RuntimeException;

// Under an attack the application keeps serving its users while everything open to strangers gets stricter
class SafeMode
{
    public static function active(): bool
    {
        // Tests run side by side and would turn it on for each other through the file
        if (app()->runningUnitTests() && config('ig-common.safe.enabled')) {
            return true;
        }
        $until = self::readSwitch();

        return $until !== null && ($until === 0 || $until > now()->getTimestamp());
    }

    /** When it turns itself off, in UTC; null when it is off or has no end. */
    public static function until(): ?CarbonInterface
    {
        $until = self::active() ? self::readSwitch() : null;

        return $until ? Carbon::createFromTimestamp($until, 'UTC') : null;
    }

    /** @param  array<string, mixed>  $context  why, for the log */
    public static function switchOn(?CarbonInterface $until = null, array $context = []): void
    {
        // Renamed into place, so that a request never reads a half-written switch
        $temporary = self::path() . '.' . getmypid();
        if (@file_put_contents($temporary, (string) ($until?->getTimestamp() ?? 0)) === false || ! @rename($temporary, self::path())) {
            throw new RuntimeException('Cannot write the safe mode switch ' . self::path());
        }
        Log::warning('Safe mode turned on', ['until' => self::until()?->toIso8601ZuluString(), ...$context]);
    }

    public static function switchOff(): void
    {
        $wasOn = self::active();
        if (is_file(self::path()) && ! @unlink(self::path())) {
            throw new RuntimeException('Cannot delete the safe mode switch ' . self::path());
        }
        if ($wasOn) {
            Log::warning('Safe mode turned off');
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
