<?php

namespace Tests\Unit\Components;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class AppIconsWithoutManifestTest extends TestCase
{
    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('ig-common.app_icons.manifest_path', null);
    }

    public function test_an_empty_manifest_path_turns_the_manifest_off()
    {
        $this->get('/site.en.webmanifest')->assertNotFound();
        $this->assertStringNotContainsString('rel="manifest"', Blade::render('<x-ig::app-icons />'));
    }
}
