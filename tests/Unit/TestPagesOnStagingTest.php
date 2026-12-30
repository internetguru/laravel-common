<?php

namespace Tests\Unit;

use Tests\TestCase;

class TestPagesOnStagingTest extends TestCase
{
    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        $app->detectEnvironment(fn (): string => 'staging');
        $app['config']->set('queue.default', 'database');
    }

    public function test_the_test_pages_answer(): void
    {
        $this->get('/error')->assertOk();
        $this->get('/toasts')->assertOk();
    }
}
