<?php

namespace Tests\Unit\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PDO;
use Tests\TestCase;

class CheckDatabaseTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->file = tempnam(sys_get_temp_dir(), 'ig-database-');
        config(['database.default' => 'checked', 'database.connections.checked' => ['driver' => 'sqlite', 'database' => $this->file]]);
        DB::statement('CREATE TABLE cards (id INTEGER PRIMARY KEY, code TEXT)');
        DB::statement('CREATE INDEX cards_code ON cards (code)');
        for ($i = 0; $i < 500; $i++) {
            DB::insert('INSERT INTO cards (code) VALUES (?)', [str_repeat((string) $i, 20)]);
        }
        DB::purge();
    }

    protected function tearDown(): void
    {
        DB::purge();
        unlink($this->file);
        parent::tearDown();
    }

    public function test_a_healthy_database_logs_nothing()
    {
        Log::spy();

        $this->artisan('ig-common:check-database')->expectsOutput('The database is fine.')->assertSuccessful();

        Log::shouldNotHaveReceived('error');
    }

    public function test_a_damaged_page_is_logged()
    {
        $this->overwrite(4096 * 3, str_repeat("\xFF", 4096));
        $this->assertDamageIsLogged();
    }

    public function test_an_unreadable_file_is_logged()
    {
        $this->overwrite(0, str_repeat('x', 100));
        $this->assertDamageIsLogged();
    }

    public function test_a_locked_database_is_not_reported_as_damaged()
    {
        $writer = new PDO('sqlite:' . $this->file);
        $writer->exec('BEGIN EXCLUSIVE');
        config(['database.connections.checked.busy_timeout' => 1]);
        Log::spy();

        try {
            $this->artisan('ig-common:check-database');
            $this->fail('The lock must not pass for a finished check.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('locked', $e->getMessage());
        }

        Log::shouldNotHaveReceived('error');
    }

    public function test_other_databases_are_not_checked()
    {
        config(['database.connections.checked' => ['driver' => 'mysql', 'host' => 'invalid', 'database' => 'x']]);

        $this->artisan('ig-common:check-database')->expectsOutputToContain('nothing to check')->assertSuccessful();
    }

    public function test_it_runs_every_hour()
    {
        $events = array_filter(app(Schedule::class)->events(), fn ($event) => str_contains((string) $event->command, 'ig-common:check-database'));

        $this->assertCount(1, $events);
        $this->assertMatchesRegularExpression('/^\d{1,2} \* \* \* \*$/', reset($events)->expression);
    }

    private function assertDamageIsLogged(): void
    {
        Log::spy();

        $this->artisan('ig-common:check-database')->assertFailed();

        Log::shouldHaveReceived('error')->withArgs(fn (string $message): bool => $message === 'Database is damaged')->once();
    }

    private function overwrite(int $offset, string $bytes): void
    {
        $handle = fopen($this->file, 'r+');
        fseek($handle, $offset);
        fwrite($handle, $bytes);
        fclose($handle);
    }
}
