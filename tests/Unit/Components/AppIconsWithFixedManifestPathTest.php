<?php

namespace Tests\Unit\Components;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class AppIconsWithFixedManifestPathTest extends TestCase
{
    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('ig-common.app_icons.manifest_path', 'manifest.json');
    }

    public function test_a_path_without_a_locale_is_served_in_the_web_group_and_cached_privately()
    {
        $response = $this->get('/manifest.json');

        $response->assertOk();
        $response->assertJson(['lang' => 'en']);
        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('<link rel="manifest" href="/manifest.json">', Blade::render('<x-ig::app-icons />'));
    }
}
