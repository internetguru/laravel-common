<?php

namespace Tests\Unit\Components;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Session\Middleware\StartSession;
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

        $response = $this->get('/site.en.webmanifest');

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

    public function test_the_manifest_is_served_without_a_session_and_can_be_cached()
    {
        $response = $this->get('/site.en.webmanifest');

        $response->assertOk();
        $this->assertSame([], $response->headers->getCookies());
        $this->assertStringContainsString('public', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('max-age=3600', (string) $response->headers->get('Cache-Control'));
    }

    public function test_the_manifest_is_named_in_the_language_of_its_path()
    {
        Config::set('languages', ['en' => 'English', 'cs' => 'Czech']);
        Lang::addLines(['layouts.app_name' => 'QR poukazy', 'layouts.description' => 'Poukazy s QR kódem'], 'cs');
        Lang::addLines(['layouts.app_name' => 'Giftcarder'], 'en');

        $response = $this->get('/site.cs.webmanifest');

        $response->assertOk();
        $response->assertJson(['name' => 'QR poukazy', 'short_name' => 'QR poukazy', 'lang' => 'cs']);
        $this->assertSame('Poukazy s QR kódem', $response->json('description'));
        $this->assertStringContainsString('"name":"QR poukazy"', $response->getContent());
        $this->get('/site.en.webmanifest')->assertJson(['name' => 'Giftcarder', 'lang' => 'en']);
    }

    public function test_a_language_the_application_does_not_offer_is_not_found()
    {
        Config::set('languages', ['en' => 'English', 'cs' => 'Czech']);

        $this->get('/site.de.webmanifest')->assertNotFound()->assertContent('');
    }

    public function test_a_page_in_a_language_the_manifest_does_not_serve_links_the_default_one()
    {
        Config::set('languages', ['en' => 'English', 'cs' => 'Czech']);
        app()->setLocale('de');

        $this->assertStringContainsString('<link rel="manifest" href="/site.en.webmanifest">', Blade::render('<x-ig::app-icons />'));
    }

    public function test_a_global_locale_middleware_leaves_the_manifest_to_its_path()
    {
        Config::set('languages', ['en' => 'English', 'cs' => 'Czech']);
        Config::set('ig-common.lang_domains', ['cs' => 'cs.example.test']);
        Lang::addLines(['layouts.app_name' => 'Giftcarder'], 'en');
        $this->app[Kernel::class]->pushMiddleware(StartSession::class);
        $this->app[Kernel::class]->pushMiddleware(SetAppLocale::class);

        // A Czech browser on the main domain would be sent to the Czech domain, a page would
        $response = $this->get('/site.en.webmanifest', ['Accept-Language' => 'cs']);

        $response->assertOk();
        $response->assertJson(['name' => 'Giftcarder', 'lang' => 'en']);
    }

    public function test_a_short_name_key_is_used_when_it_exists()
    {
        Config::set('ig-common.app_icons.short_name_key', 'layouts.short_name');
        Lang::addLines(['layouts.app_name' => 'Giftcarder for merchants', 'layouts.short_name' => 'Giftcarder'], 'en');

        $this->get('/site.en.webmanifest')->assertJson([
            'name' => 'Giftcarder for merchants',
            'short_name' => 'Giftcarder',
        ]);
    }

    public function test_the_manifest_is_not_remembered_as_the_previous_url_by_a_global_session()
    {
        $this->app[Kernel::class]->pushMiddleware(StartSession::class);
        Route::get('/app-icons-page', fn () => 'page');

        $this->get('/app-icons-page');
        $response = $this->get('/site.en.webmanifest')->assertOk();

        $this->assertSame(url('/app-icons-page'), session()->previousUrl());
        // The session cookie must never reach a shared cache
        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('public', (string) $response->headers->get('Cache-Control'));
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
        $this->assertStringContainsString('<link rel="manifest" href="/site.en.webmanifest">', $html);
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

        $this->get('/site.en.webmanifest')->assertJsonPath('icons', [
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
        Route::get('/site.{locale}.webmanifest', fn () => response()->json(['name' => 'Own']));

        $this->get('/site.en.webmanifest')->assertJson(['name' => 'Own']);
    }
}
