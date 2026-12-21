<?php

namespace Tests\Unit;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MaskQueryBindingsTest extends TestCase
{
    private bool $mask = true;

    private string $environment = 'local';

    /**
     * Set the options before the providers register, as an application's environment does.
     */
    protected function resolveApplicationConfiguration($app)
    {
        parent::resolveApplicationConfiguration($app);

        $app->detectEnvironment(fn () => $this->environment);
        // Outside unit tests the queue must not be sync
        $app['config']->set('queue.default', 'null');
        $app['config']->set('ig-common.mask_query_bindings', $this->mask);
        $app['config']->set('database.connections.second', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
    }

    private function failedQueryMessage(?string $connection = null): string
    {
        try {
            DB::connection($connection)->select('select * from missing_table where email = ?', ['jane@example.com']);
        } catch (QueryException $e) {
            return $e->getMessage();
        }

        $this->fail('The query did not fail.');
    }

    private function restartWith(bool $mask, string $environment): void
    {
        $this->mask = $mask;
        $this->environment = $environment;
        $this->refreshApplication();
    }

    public function test_a_failed_query_shows_its_sql_without_the_values_on_every_connection()
    {
        foreach ([null, 'second'] as $connection) {
            $message = $this->failedQueryMessage($connection);

            $this->assertStringNotContainsString('jane@example.com', $message);
            $this->assertStringContainsString('where email = ?', $message);
        }
    }

    public function test_the_values_stay_when_masking_is_off()
    {
        $this->restartWith(mask: false, environment: 'local');

        $this->assertStringContainsString('jane@example.com', $this->failedQueryMessage());
    }

    public function test_the_values_stay_in_unit_tests()
    {
        $this->restartWith(mask: true, environment: 'testing');

        $this->assertStringContainsString('jane@example.com', $this->failedQueryMessage());
    }
}
