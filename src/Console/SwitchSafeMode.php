<?php

namespace InternetGuru\LaravelCommon\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use InternetGuru\LaravelCommon\Support\SafeMode;

class SwitchSafeMode extends Command
{
    private const UNITS = ['m' => 60, 'h' => 3600, 'd' => 86400];

    private const UNTIL_FORMAT = 'Y-m-d H:i';

    protected $signature = 'ig:safe
        {action=status : on, off or status}
        {--for= : Turn itself off after this long, e.g. 30m, 2h or 1d}
        {--until= : Turn itself off at this time in UTC, e.g. "2027-01-02 08:00"}';

    protected $description = 'Turn safe mode on or off, or tell whether it is on';

    public function handle(): int
    {
        return match ($this->argument('action')) {
            'on' => $this->switchOn(),
            'off' => $this->switchOff(),
            'status' => $this->status(),
            default => $this->refuse('Use on, off or status.'),
        };
    }

    private function switchOn(): int
    {
        $for = $this->option('for');
        $until = $this->option('until');
        if ($for !== null && $until !== null) {
            return $this->refuse('Give either --for or --until.');
        }

        $end = match (true) {
            $for !== null => $this->endAfter((string) $for),
            $until !== null => $this->endAt((string) $until),
            default => null,
        };
        if ($end === null && $for !== null) {
            return $this->refuse('Give --for as minutes, hours or days, e.g. 30m, 2h or 1d.');
        }
        if ($end === null && $until !== null) {
            return $this->refuse('Give --until as a UTC date and time to come, e.g. "' . Carbon::now('UTC')->addDay()->format(self::UNTIL_FORMAT) . '".');
        }
        SafeMode::switchOn($end);

        return $this->status();
    }

    private function endAfter(string $for): ?Carbon
    {
        return preg_match('/^([1-9]\d{0,4})([mhd])$/', $for, $match) === 1
            ? Carbon::now()->addSeconds((int) $match[1] * self::UNITS[$match[2]])
            : null;
    }

    private function endAt(string $until): ?Carbon
    {
        $end = Carbon::canBeCreatedFromFormat($until, self::UNTIL_FORMAT)
            ? Carbon::createFromFormat('!' . self::UNTIL_FORMAT, $until, 'UTC')
            : null;

        // A date such as February 30 would silently roll over to March
        return $end?->format(self::UNTIL_FORMAT) === $until && $end->isFuture() ? $end : null;
    }

    private function switchOff(): int
    {
        SafeMode::switchOff();

        return $this->status();
    }

    private function status(): int
    {
        $this->info(match (true) {
            SafeMode::until() !== null => 'Safe mode is on until ' . SafeMode::until()->format(self::UNTIL_FORMAT) . ' UTC.',
            SafeMode::active() => 'Safe mode is on until it is turned off.',
            default => 'Safe mode is off.',
        });

        return self::SUCCESS;
    }

    private function refuse(string $message): int
    {
        $this->error($message);

        return self::INVALID;
    }
}
