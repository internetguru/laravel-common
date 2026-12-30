<?php

namespace Tests\Unit\Middleware;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Session;
use InternetGuru\LaravelCommon\Http\Middleware\SetAppLocale;
use Tests\TestCase;

class SetAppLocaleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Config::set('languages', ['en' => 'English', 'es' => 'Spanish']);
    }

    public function test_handle_with_valid_lang_parameter()
    {
        $middleware = new SetAppLocale;
        $request = Request::create('/some-path?lang=es', 'GET');
        $next = function ($request) {
            return $request;
        };

        $response = $middleware->handle($request, $next);

        $this->assertEquals('es', App::getLocale());
        $this->assertEquals('es', Session::get('locale'));
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertEquals('/some-path', parse_url($response->getTargetUrl(), PHP_URL_PATH));
    }

    public function test_a_change_of_language_keeps_the_rest_of_the_address()
    {
        $go = fn (string $uri) => (new SetAppLocale)->handle(Request::create($uri), fn ($request) => $request)->getTargetUrl();

        $this->assertSame('http://localhost/some-path?origin=https%3A%2F%2Fexample.com&page=2', $go('/some-path?origin=https%3A%2F%2Fexample.com&lang=es&page=2'));
        $this->assertSame('http://localhost/some-path', $go('/some-path?lang=es'));

        Config::set('ig-common.lang_domains', ['es' => 'example.es']);
        $this->assertSame('http://example.es/some-path?lang=es&page=2', $go('/some-path?page=2&lang=es'));
    }

    public function test_handle_with_invalid_lang_parameter()
    {
        $middleware = new SetAppLocale;
        $request = Request::create('/some-path?lang=fr', 'GET');
        $next = function ($request) {
            return $request;
        };

        $middleware->handle($request, $next);

        $this->assertEquals(config('app.locale'), App::getLocale());
        $this->assertEquals(config('app.locale'), Session::get('locale'));
    }

    public function test_handle_uses_session_locale()
    {
        Session::put('locale', 'es');

        $middleware = new SetAppLocale;
        $request = Request::create('/some-path', 'GET');
        $next = function ($request) {
            return $request;
        };

        $middleware->handle($request, $next);

        $this->assertEquals('es', App::getLocale());
    }

    public function test_handle_detects_language_from_request()
    {
        $middleware = new SetAppLocale;
        $request = Request::create('/some-path', 'GET');
        $request->headers->set('Accept-Language', 'es,en;q=0.8');
        $next = function ($request) {
            return $request;
        };

        $middleware->handle($request, $next);

        $this->assertEquals('es', App::getLocale());
        $this->assertEquals('es', Session::get('locale'));
    }

    public function test_handle_defaults_to_app_locale()
    {
        $middleware = new SetAppLocale;
        $request = Request::create('/some-path', 'GET');
        $next = function ($request) {
            return $request;
        };

        $middleware->handle($request, $next);

        $this->assertEquals(config('app.locale'), App::getLocale());
        $this->assertEquals(config('app.locale'), Session::get('locale'));
    }

    public function test_detect_lang_returns_supported_language()
    {
        $middleware = new SetAppLocale;
        $request = Request::create('/some-path', 'GET');
        $request->headers->set('Accept-Language', 'es,en;q=0.8');

        $lang = $middleware->detectLang($request);

        $this->assertEquals('es', $lang);
    }

    public function test_detect_lang_returns_default_when_no_supported_language()
    {
        Config::set('app.locale', 'en');
        $middleware = new SetAppLocale;
        $request = Request::create('/some-path', 'GET');
        $request->headers->set('Accept-Language', 'fr,de;q=0.8');

        $lang = $middleware->detectLang($request);

        $this->assertEquals('en', $lang);
    }

    public function test_handle_browser_detection_redirects_to_lang_domain()
    {
        Config::set('ig-common.lang_domains', ['cs' => 'qrpoukazy.cz']);
        Config::set('app.locale', 'en');
        Config::set('languages', ['cs' => 'Česky', 'en' => 'English', 'da' => 'Dansk']);

        $middleware = new SetAppLocale;
        $request = Request::create('http://www.giftcarder.io/some-path', 'GET');
        $request->headers->set('Accept-Language', 'cs,cs-CZ;q=0.9');
        $next = function ($request) {
            return $request;
        };

        $response = $middleware->handle($request, $next);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertStringContainsString('qrpoukazy.cz', $response->getTargetUrl());
        $this->assertStringContainsString('lang=cs', $response->getTargetUrl());
    }

    public function test_handle_browser_detection_serves_unmapped_language_on_main_domain()
    {
        Config::set('ig-common.lang_domains', ['cs' => 'qrpoukazy.cz']);
        Config::set('app.locale', 'en');
        Config::set('languages', ['cs' => 'Česky', 'en' => 'English', 'da' => 'Dansk']);

        $middleware = new SetAppLocale;
        $request = Request::create('http://www.giftcarder.io/some-path', 'GET');
        $request->headers->set('Accept-Language', 'da,da-DK;q=0.9');
        $next = function ($request) {
            return $request;
        };

        $middleware->handle($request, $next);

        $this->assertEquals('da', App::getLocale());
        $this->assertEquals('da', Session::get('locale'));
    }

    public function test_handle_enforces_lang_domain_language()
    {
        Config::set('ig-common.lang_domains', ['en' => 'giftcarder.io']);
        Config::set('languages', ['cs' => 'Česky', 'en' => 'English']);

        $middleware = new SetAppLocale;
        $request = Request::create('http://giftcarder.io/some-path', 'GET');
        $next = function ($request) {
            return $request;
        };

        $middleware->handle($request, $next);

        $this->assertEquals('en', App::getLocale());
        $this->assertEquals('en', Session::get('locale'));
    }

    public function test_handle_redirects_lang_param_to_lang_domain()
    {
        Config::set('ig-common.lang_domains', ['en' => 'giftcarder.io']);
        Config::set('languages', ['cs' => 'Česky', 'en' => 'English']);

        $middleware = new SetAppLocale;
        $request = Request::create('http://qrpoukazy.cz/some-path?lang=en', 'GET', ['lang' => 'en']);
        $next = function ($request) {
            return $request;
        };

        $response = $middleware->handle($request, $next);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertStringContainsString('giftcarder.io', $response->getTargetUrl());
        $this->assertStringContainsString('lang=en', $response->getTargetUrl());
    }

    public function test_handle_lang_param_on_lang_domain_redirects_to_main_domain()
    {
        Config::set('ig-common.lang_domains', ['en' => 'giftcarder.io']);
        Config::set('app.www', 'qrpoukazy.cz');
        Config::set('languages', ['cs' => 'Česky', 'en' => 'English']);

        $middleware = new SetAppLocale;
        $request = Request::create('http://giftcarder.io/some-path?lang=cs', 'GET', ['lang' => 'cs']);
        $next = function ($request) {
            return $request;
        };

        $response = $middleware->handle($request, $next);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertStringContainsString('qrpoukazy.cz', $response->getTargetUrl());
        $this->assertStringContainsString('lang=cs', $response->getTargetUrl());
    }

    public function test_handle_lang_param_to_lang_domain_overrides_stale_session()
    {
        Config::set('ig-common.lang_domains', ['cs' => 'qrpoukazy.cz']);
        Config::set('app.www', 'www.giftcarder.io');
        Config::set('languages', ['cs' => 'Česky', 'da' => 'Dansk', 'en' => 'English']);

        // Simulate: user was on qrpoukazy.cz before with da, then clicks ?lang=cs from www.giftcarder.io
        $middleware = new SetAppLocale;
        $request = Request::create('http://www.giftcarder.io/some-path?lang=cs', 'GET', ['lang' => 'cs']);
        $next = function ($request) {
            return $request;
        };

        $response = $middleware->handle($request, $next);

        // Must redirect to qrpoukazy.cz WITH ?lang=cs so the stale session there is overridden
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertStringContainsString('qrpoukazy.cz', $response->getTargetUrl());
        $this->assertStringContainsString('lang=cs', $response->getTargetUrl());
    }

    public function test_handle_session_locale_redirects_to_lang_domain()
    {
        Config::set('ig-common.lang_domains', ['en' => 'giftcarder.io']);
        Config::set('languages', ['cs' => 'Česky', 'en' => 'English']);
        Session::put('locale', 'en');

        $middleware = new SetAppLocale;
        $request = Request::create('http://qrpoukazy.cz/some-path', 'GET');
        $next = function ($request) {
            return $request;
        };

        $response = $middleware->handle($request, $next);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertStringContainsString('giftcarder.io', $response->getTargetUrl());
    }

    public function test_handle_on_lang_domain_redirects_mismatched_session_locale()
    {
        Config::set('ig-common.lang_domains', ['en' => 'giftcarder.io']);
        Config::set('app.www', 'qrpoukazy.cz');
        Config::set('languages', ['cs' => 'Česky', 'en' => 'English']);
        Session::put('locale', 'cs');

        $middleware = new SetAppLocale;
        $request = Request::create('http://giftcarder.io/some-path', 'GET');
        $next = function ($request) {
            return $request;
        };

        $response = $middleware->handle($request, $next);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertStringContainsString('qrpoukazy.cz', $response->getTargetUrl());
    }

    public function test_a_preferred_locale_wins_over_the_session()
    {
        Session::put('locale', 'en');
        $middleware = new class extends SetAppLocale
        {
            protected function preferredLocale(): ?string
            {
                return 'es';
            }
        };

        $middleware->handle(Request::create('/some-path', 'GET'), fn ($request) => $request);

        $this->assertEquals('es', App::getLocale());
    }

    public function test_a_chosen_locale_is_remembered_but_a_restored_one_is_not()
    {
        $middleware = new class extends SetAppLocale
        {
            /** @var list<string> */
            public array $remembered = [];

            protected function rememberLocale(string $lang): void
            {
                $this->remembered[] = $lang;
            }
        };

        $middleware->handle(Request::create('/some-path?lang=es', 'GET'), fn ($request) => $request);
        $middleware->handle(Request::create('/some-path', 'GET'), fn ($request) => $request);

        $this->assertSame(['es'], $middleware->remembered);
    }

    public function test_a_chosen_locale_is_kept_in_a_cookie_for_thirty_days()
    {
        (new SetAppLocale)->handle(Request::create('/some-path?lang=es', 'GET'), fn ($request) => $request);

        $cookie = Cookie::queued('locale');
        $this->assertNotNull($cookie);
        $this->assertSame('es', $cookie->getValue());
        $this->assertEqualsWithDelta(time() + 30 * 24 * 60 * 60, $cookie->getExpiresTime(), 5);
    }

    public function test_a_detected_or_session_locale_is_not_kept_in_a_cookie()
    {
        $request = Request::create('/some-path', 'GET');
        $request->headers->set('Accept-Language', 'es');
        (new SetAppLocale)->handle($request, fn ($request) => $request);

        Session::put('locale', 'en');
        (new SetAppLocale)->handle(Request::create('/some-path', 'GET'), fn ($request) => $request);

        $this->assertNull(Cookie::queued('locale'));
    }

    public function test_the_cookie_restores_the_locale_without_a_session()
    {
        $request = Request::create('/some-path', 'GET', cookies: ['locale' => 'es']);
        $request->headers->set('Accept-Language', 'en');

        (new SetAppLocale)->handle($request, fn ($request) => $request);

        $this->assertEquals('es', App::getLocale());
        $this->assertEquals('es', Session::get('locale'));
    }

    public function test_the_session_wins_over_the_cookie()
    {
        Session::put('locale', 'en');

        (new SetAppLocale)->handle(Request::create('/some-path', 'GET', cookies: ['locale' => 'es']), fn ($request) => $request);

        $this->assertEquals('en', App::getLocale());
    }

    public function test_a_cookie_with_a_language_not_offered_is_ignored()
    {
        $request = Request::create('/some-path', 'GET', cookies: ['locale' => 'fr']);
        $request->headers->set('Accept-Language', 'es');

        (new SetAppLocale)->handle($request, fn ($request) => $request);

        $this->assertEquals('es', App::getLocale());
    }

    public function test_the_cookie_can_be_turned_off()
    {
        Config::set('ig-common.locale_cookie_days', 0);

        (new SetAppLocale)->handle(Request::create('/some-path?lang=es', 'GET'), fn ($request) => $request);

        $this->assertNull(Cookie::queued('locale'));
    }

    public function test_lang_domains_are_read_from_the_environment_format()
    {
        putenv('LANG_DOMAINS=cs:example.cz,da:example.dk');
        $config = require __DIR__ . '/../../../config/ig-common.php';
        putenv('LANG_DOMAINS');

        $this->assertSame(['cs' => 'example.cz', 'da' => 'example.dk'], $config['lang_domains']);
    }
}
