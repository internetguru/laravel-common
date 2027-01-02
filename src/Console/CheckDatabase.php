<?php

namespace InternetGuru\LaravelCommon\Console;

use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CheckDatabase extends Command
{
    /** SQLITE_CORRUPT and SQLITE_NOTADB; any other failure, such as a locked database, says nothing about damage. */
    private const DAMAGE_CODES = [11, 26];

    protected $signature = 'ig-common:check-database';

    protected $description = 'Log an error when the SQLite database is damaged';

    public function handle(): int
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->info('The database is not SQLite; nothing to check.');

            return self::SUCCESS;
        }

        $problem = $this->problem();
        if ($problem === null) {
            $this->info('The database is fine.');

            return self::SUCCESS;
        }

        Log::error('Database is damaged', ['problem' => $problem]);
        $this->error("The database is damaged: $problem");

        return self::FAILURE;
    }

    private function problem(): ?string
    {
        try {
            $result = (string) DB::scalar('PRAGMA integrity_check(1)');
        } catch (QueryException $e) {
            if (! in_array($e->errorInfo[1] ?? null, self::DAMAGE_CODES, true)) {
                throw $e;
            }

            return (string) ($e->errorInfo[2] ?? 'unreadable');
        }

        return $result === 'ok' ? null : $result;
    }
}
