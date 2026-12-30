<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TestPagesInProductionTest extends TestCase
{
    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        $app->detectEnvironment(fn (): string => 'production');
        $app['config']->set('queue.default', 'database');
        $app['config']->set('ig-common.privacy.enabled', true);
    }

    #[DataProvider('pages')]
    public function test_a_test_page_answers_404(string $uri): void
    {
        $this->get($uri)->assertNotFound();
    }

    /** @return list<array{string}> */
    public static function pages(): array
    {
        return [['/error'], ['/error/500'], ['/error/connect'], ['/i18n'], ['/i18n/missing-all'], ['/image-check'], ['/image-check/sample.png'], ['/toasts']];
    }

    public function test_the_named_routes_do_not_exist(): void
    {
        $this->assertFalse(Route::has('error.500'));
        $this->assertFalse(Route::has('toasts.index'));
    }

    public function test_the_privacy_page_stays(): void
    {
        $this->assertTrue(Route::has('privacy'));
    }
}
