<?php

namespace Tests;

use BladeUI\Icons\BladeIconsServiceProvider;
use Illuminate\Foundation\Application;
use InternetGuru\LaravelCommon\CommonServiceProvider;
use InternetGuru\LaravelRecaptchaV3\RecaptchaV3ServiceProvider;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;
use OwenVoke\BladeFontAwesome\BladeFontAwesomeServiceProvider;

abstract class TestCase extends BaseTestCase
{
    /**
     * Get package providers.
     *
     * @param  Application  $app
     * @return array
     */
    protected function getPackageProviders($app)
    {
        return [
            CommonServiceProvider::class,
            RecaptchaV3ServiceProvider::class,
            LivewireServiceProvider::class,
            BladeIconsServiceProvider::class,
            BladeFontAwesomeServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app)
    {
        // Create necessary storage directories for the test environment
        $this->createTestDirectories();

        // Set up the view compiled path
        $app['config']->set('view.compiled', __DIR__ . '/cache');

        // Set up cache configuration
        $app['config']->set('cache.default', 'array');
        $app['config']->set('session.driver', 'array');
    }

    protected function createTestDirectories()
    {
        // Create required storage directories for the test
        $dirs = [
            storage_path('app'),
            storage_path('framework/cache'),
            storage_path('framework/views'),
            storage_path('framework/sessions'),
            storage_path('logs'),
        ];

        foreach ($dirs as $dir) {
            if (! is_dir($dir)) {
                mkdir($dir, 0777, true);
            }
        }
    }
}
