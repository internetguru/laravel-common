<?php

namespace Tests\Unit\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use InternetGuru\LaravelCommon\Contracts\ProvidesAppIcons;
use InternetGuru\LaravelCommon\Http\Middleware\SetAppLocale;
use Tests\TestCase;

class AppIconsTest extends TestCase
{
    /** @var list<string> */
    private array $createdFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    private function publicFiles(string ...$paths): void
    {
        foreach ($paths as $path) {
            $file = public_path($path);
            if (! is_file($file)) {
                file_put_contents($file, 'icon');
                $this->createdFiles[] = $file;
            }
        }
    }

    public function test_the_manifest_lists_the_installed_app_icons_that_exist()
    {
        Config::set('app.name', 'Example');
        $this->publicFiles('icon-192.png', 'icon-maskable-512.png');

        $response = $this->get('/site.webmanifest');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/manifest+json');
        $response->assertJson([
            'id' => '/',
            'name' => 'Example',
            'short_name' => 'Example',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'theme_color' => '#ffffff',
            'background_color' => '#ffffff',
            'lang' => 'en',
        ]);
        $this->assertSame([
            ['src' => asset('icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'],
            ['src' => asset('icon-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ], $response->json('icons'));
        $this->assertArrayNotHasKey('orientation', $response->json());
    }

    public function test_the_manifest_is_named_in_the_language_of_its_domain()
    {
        Config::set('languages', ['en' => 'English', 'cs' => 'Czech']);
        Config::set('ig-common.lang_domains', ['cs' => 'cs.example.test']);
        Lang::addLines(['layouts.app_name' => 'QR poukazy', 'layouts.description' => 'Poukazy s QR kódem'], 'cs');
        Lang::addLines(['layouts.app_name' => 'Giftcarder'], 'en');
        $this->app['router']->pushMiddlewareToGroup('web', SetAppLocale::class);

        $response = $this->get('http://cs.example.test/site.webmanifest');

        $response->assertOk();
        $response->assertJson(['name' => 'QR poukazy', 'short_name' => 'QR poukazy', 'lang' => 'cs']);
        $this->assertSame('Poukazy s QR kódem', $response->json('description'));
        $this->assertStringContainsString('"name":"QR poukazy"', $response->getContent());
    }

    public function test_a_short_name_key_is_used_when_it_exists()
    {
        Config::set('ig-common.app_icons.short_name_key', 'layouts.short_name');
        Lang::addLines(['layouts.app_name' => 'Giftcarder for merchants', 'layouts.short_name' => 'Giftcarder'], 'en');

        $this->get('/site.webmanifest')->assertJson([
            'name' => 'Giftcarder for merchants',
            'short_name' => 'Giftcarder',
        ]);
    }

    public function test_the_manifest_is_not_remembered_as_the_previous_url()
    {
        Route::middleware('web')->get('/app-icons-page', fn () => 'page');

        $this->get('/app-icons-page');
        $this->get('/site.webmanifest')->assertOk();

        $this->assertSame(url('/app-icons-page'), session()->previousUrl());
    }

    public function test_the_head_links_the_icons_that_exist_and_the_manifest()
    {
        Config::set('app.name', 'Example');
        $this->publicFiles('favicon.ico', 'favicon.svg', 'favicon-32x32.png', 'apple-touch-icon.png');

        $html = Blade::render('<x-ig::app-icons />');

        $this->assertStringContainsString('<link rel="icon" href="' . asset('favicon.ico') . '" sizes="32x32">', $html);
        $this->assertStringContainsString('<link rel="icon" href="' . asset('favicon.svg') . '" type="image/svg+xml">', $html);
        $this->assertStringContainsString('<link rel="icon" href="' . asset('favicon-32x32.png') . '" type="image/png" sizes="32x32">', $html);
        $this->assertStringNotContainsString('favicon-16x16.png', $html);
        $this->assertStringContainsString('<link rel="apple-touch-icon" href="' . asset('apple-touch-icon.png') . '">', $html);
        $this->assertStringContainsString('<link rel="manifest" href="/site.webmanifest" crossorigin="use-credentials">', $html);
        $this->assertStringContainsString('<meta name="theme-color" content="#ffffff">', $html);
        $this->assertStringContainsString('<meta name="apple-mobile-web-app-title" content="Example">', $html);
    }

    public function test_a_bound_icon_provider_feeds_the_head_and_the_manifest()
    {
        $this->app->instance(ProvidesAppIcons::class, new class implements ProvidesAppIcons
        {
            public function favicons(): array
            {
                return [['href' => '/storage/shop.png', 'type' => 'image/png']];
            }

            public function appleTouchIcon(): ?string
            {
                return '/storage/shop-touch.png';
            }

            public function manifestIcons(): array
            {
                return [['src' => '/storage/shop.svg', 'sizes' => 'any', 'type' => 'image/svg+xml']];
            }
        });

        $html = Blade::render('<x-ig::app-icons />');
        $this->assertStringContainsString('<link rel="icon" href="/storage/shop.png" type="image/png">', $html);
        $this->assertStringContainsString('<link rel="apple-touch-icon" href="/storage/shop-touch.png">', $html);

        $this->get('/site.webmanifest')->assertJsonPath('icons', [
            ['src' => '/storage/shop.svg', 'sizes' => 'any', 'type' => 'image/svg+xml'],
        ]);
    }

    public function test_favicon_attributes_are_escaped_and_limited_to_known_ones()
    {
        $this->app->instance(ProvidesAppIcons::class, new class implements ProvidesAppIcons
        {
            public function favicons(): array
            {
                return [['href' => '/x" onload="alert(1)&', 'onerror' => 'alert(2)']];
            }

            public function appleTouchIcon(): ?string
            {
                return null;
            }

            public function manifestIcons(): array
            {
                return [];
            }
        });

        $html = Blade::render('<x-ig::app-icons />');

        $this->assertStringContainsString('<link rel="icon" href="/x&quot; onload=&quot;alert(1)&amp;">', $html);
        $this->assertStringNotContainsString('onerror', $html);
    }

    public function test_an_application_route_on_the_same_path_replaces_the_package_route()
    {
        Route::middleware('web')->get('/site.webmanifest', fn () => response()->json(['name' => 'Own']));

        $this->get('/site.webmanifest')->assertJson(['name' => 'Own']);
    }
}
