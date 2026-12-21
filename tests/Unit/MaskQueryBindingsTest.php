<?php

namespace Tests\Unit;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MaskQueryBindingsTest extends TestCase
{
    private bool $mask = true;

    /**
     * Set the option before the providers register, as an application's environment does.
     */
    protected function resolveApplicationConfiguration($app)
    {
        parent::resolveApplicationConfiguration($app);

        $app['config']->set('ig-common.mask_query_bindings', $this->mask);
    }

    private function failedQueryMessage(): string
    {
        try {
            DB::select('select * from missing_table where email = ?', ['jane@example.com']);
        } catch (QueryException $e) {
            return $e->getMessage();
        }

        $this->fail('The query did not fail.');
    }

    public function test_a_failed_query_shows_its_sql_without_the_values()
    {
        $message = $this->failedQueryMessage();

        $this->assertStringNotContainsString('jane@example.com', $message);
        $this->assertStringContainsString('where email = ?', $message);
    }

    public function test_the_values_stay_when_masking_is_off()
    {
        $this->mask = false;
        $this->refreshApplication();

        $this->assertStringContainsString('jane@example.com', $this->failedQueryMessage());
    }
}
