<?php

namespace InternetGuru\LaravelCommon\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use InternetGuru\LaravelCommon\Support\SafeMode;

class SwitchSafeMode extends Command
{
    private const UNITS = ['m' => 60, 'h' => 3600, 'd' => 86400];

    protected $signature = 'ig:safe
        {action=status : on, off or status}
        {--for= : Turn itself off after this long, e.g. 30m, 2h or 1d}';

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
        if ($for === null) {
            SafeMode::switchOn();

            return $this->status();
        }

        if (preg_match('/^([1-9]\d{0,4})([mhd])$/', (string) $for, $match) !== 1) {
            return $this->refuse('Give --for as minutes, hours or days, e.g. 30m, 2h or 1d.');
        }
        SafeMode::switchOn(Carbon::now()->addSeconds((int) $match[1] * self::UNITS[$match[2]]));

        return $this->status();
    }

    private function switchOff(): int
    {
        SafeMode::switchOff();

        return $this->status();
    }

    private function status(): int
    {
        $this->info(match (true) {
            SafeMode::isConfigured() => 'Safe mode is on, set by APP_SAFE; only the configuration turns it off.',
            SafeMode::until() !== null => 'Safe mode is on until ' . SafeMode::until()->toDateTimeString() . ' (' . config('app.timezone') . ').',
            SafeMode::isSwitchedOn() => 'Safe mode is on until it is turned off.',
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
