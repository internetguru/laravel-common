<?php

namespace Tests\Unit\Middleware;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use InternetGuru\LaravelCommon\CommonServiceProvider;
use InternetGuru\LaravelCommon\Support\HumanPass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HumanCheckTest extends TestCase
{
    private const BROWSER = ['HTTP_USER_AGENT' => 'Mozilla/5.0 (X11) Chrome/159'];

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'ig-common.human_check.enabled' => true,
            'ig-common.human_check.site_key' => 'site-key',
            'ig-common.human_check.secret_key' => 'secret-key',
            'ig-common.human_check.except' => ['orders/*/status'],
            'ig-common.human_check.allow_ips' => ['192.0.2.0/24'],
        ]);
        Route::any('/page', fn () => 'content');
        Route::get('/orders/{code}/status', fn () => 'paid');
        Http::preventStrayRequests();
    }

    private function cloudflareAnswers(bool $success, array $errors = []): void
    {
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => $success, 'error-codes' => $errors])]);
    }

    private function solve(string $token = 'token', array $server = self::BROWSER): TestResponse
    {
        return $this->call('POST', '/human-check', ['token' => $token], [], [], $server);
    }

    private function passCookie(): string
    {
        $this->cloudflareAnswers(true);

        return $this->solve()->assertNoContent()->getCookie(HumanPass::COOKIE, false)->getValue();
    }

    private function visit(string $cookie = '', array $server = [], string $url = '/page', string $method = 'GET'): TestResponse
    {
        return $this->call($method, $url, [], [HumanPass::COOKIE => $cookie], [], $server + self::BROWSER);
    }

    public function test_a_visitor_without_a_pass_gets_the_check_instead_of_the_page()
    {
        $this->visit()
            ->assertForbidden()
            ->assertSee('data-sitekey="site-key"', false)
            ->assertDontSee('content</', false)
            ->assertDontSee('secret-key')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function test_safe_mode_alone_can_turn_the_check_on_but_only_with_keys()
    {
        config(['ig-common.human_check.enabled' => false, 'ig-common.human_check.in_safe_mode' => true]);
        $this->visit()->assertOk();

        config(['ig-common.safe.enabled' => true]);
        $this->visit()->assertForbidden();

        config(['ig-common.human_check.secret_key' => null]);
        $this->visit()->assertOk();
    }

    public function test_an_unknown_address_is_refused_the_same_way()
    {
        $this->visit(url: '/no-such-page')->assertForbidden();
    }

    public function test_a_form_without_a_pass_is_refused()
    {
        $this->visit(method: 'POST')->assertForbidden();
    }

    public function test_the_check_speaks_the_language_of_the_browser()
    {
        $this->visit(server: ['HTTP_ACCEPT_LANGUAGE' => 'cs-CZ,cs;q=0.9'])->assertSee('Ověřujeme');
    }

    public function test_a_language_the_package_lacks_falls_back_to_english()
    {
        config(['app.locale' => 'de']);

        $this->visit(server: ['HTTP_ACCEPT_LANGUAGE' => 'de-DE'])->assertSee('<html lang="en"', false);
    }

    public function test_passing_the_check_opens_the_page()
    {
        $this->visit($this->passCookie())->assertOk()->assertSee('content');

        Http::assertSent(fn ($request) => $request['secret'] === 'secret-key' && $request['response'] === 'token');
    }

    public function test_the_pass_is_hidden_from_scripts()
    {
        $this->cloudflareAnswers(true);
        $cookie = $this->solve()->getCookie(HumanPass::COOKIE, false);

        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
    }

    public function test_a_failed_check_gives_no_pass()
    {
        $this->cloudflareAnswers(false, ['invalid-input-response']);

        $this->solve()->assertUnprocessable()->assertCookieMissing(HumanPass::COOKIE);
    }

    public function test_one_token_gives_one_pass()
    {
        $this->cloudflareAnswers(true);

        $this->solve()->assertNoContent();
        $this->solve()->assertUnprocessable()->assertCookieMissing(HumanPass::COOKIE);
    }

    public function test_a_missing_token_never_reaches_cloudflare()
    {
        Http::fake();

        $this->solve('')->assertUnprocessable();
        $this->call('POST', '/human-check', ['token' => ['a']], [], [], self::BROWSER)->assertUnprocessable();

        Http::assertNothingSent();
    }

    public function test_nobody_new_gets_in_while_cloudflare_is_down()
    {
        Http::fake(fn () => throw new ConnectionException('down'));

        $this->solve()->assertStatus(503)->assertCookieMissing(HumanPass::COOKIE);
    }

    public function test_a_wrong_secret_gives_no_pass()
    {
        $this->cloudflareAnswers(false, ['invalid-input-secret']);

        $this->solve()->assertStatus(503)->assertCookieMissing(HumanPass::COOKIE);
    }

    public function test_tries_are_limited()
    {
        $this->cloudflareAnswers(false);
        foreach (range(1, 20) as $try) {
            $this->solve("token-$try")->assertUnprocessable();
        }

        $this->solve('one-more')->assertTooManyRequests();
    }

    public function test_a_forged_or_foreign_value_is_no_pass()
    {
        $foreign = Crypt::encryptString((string) json_encode(['purpose' => 'other', 'expires' => PHP_INT_MAX]));

        $this->visit('forged')->assertForbidden();
        $this->visit($foreign)->assertForbidden();
    }

    #[DataProvider('elsewhere')]
    public function test_a_pass_works_only_where_it_was_given(array $server, string $url)
    {
        $this->visit($this->passCookie(), $server, $url)->assertForbidden();
    }

    /** @return array<string, array{array<string, string>, string}> */
    public static function elsewhere(): array
    {
        return [
            'another browser' => [['HTTP_USER_AGENT' => 'curl/8'], '/page'],
            'another site' => [[], 'http://other.test/page'],
        ];
    }

    public function test_an_expired_pass_leads_to_the_check_but_lets_an_open_page_finish()
    {
        $cookie = $this->passCookie();

        $this->travel(1441)->minutes();
        $this->visit($cookie)->assertForbidden();
        $this->visit($cookie, ['HTTP_X_LIVEWIRE' => '1'], method: 'POST')->assertOk();

        $this->travel(1441)->minutes();
        $this->visit($cookie, ['HTTP_X_LIVEWIRE' => '1'], method: 'POST')->assertStatus(419);
    }

    public function test_a_shared_pass_runs_out()
    {
        config(['ig-common.human_check.requests_per_minute' => 2]);
        $cookie = $this->passCookie();

        $this->visit($cookie)->assertOk();
        $this->visit($cookie)->assertOk();
        $this->visit($cookie)->assertForbidden();
    }

    public function test_payment_notifications_monitoring_and_the_manifest_pass_without_the_check()
    {
        $this->visit(url: '/orders/abc/status')->assertOk();
        $this->visit(server: ['REMOTE_ADDR' => '192.0.2.7'])->assertOk();
        $this->visit(url: '/site.en.webmanifest')->assertOk();
    }

    public function test_a_manifest_path_with_a_leading_slash_passes_too()
    {
        config(['ig-common.app_icons.manifest_path' => '/site.{locale}.webmanifest']);

        $this->visit(url: '/site.en.webmanifest')->assertOk();
    }

    public function test_an_order_itself_is_not_open()
    {
        $this->visit(url: '/orders/abc')->assertForbidden();
    }

    public function test_without_keys_nobody_gets_in()
    {
        config(['ig-common.human_check.secret_key' => null]);

        $this->visit()->assertForbidden();
    }

    public function test_background_requests_without_a_pass_get_no_page()
    {
        $this->visit(server: ['HTTP_X_LIVEWIRE' => '1'], method: 'POST')->assertStatus(419)->assertContent('');
        $this->visit(server: ['HTTP_ACCEPT' => 'application/json'])->assertForbidden()->assertContent('');
    }

    public function test_headers_of_a_background_request_do_not_prolong_a_pass()
    {
        $cookie = $this->passCookie();
        $this->travel(1441)->minutes();

        $this->visit($cookie, ['HTTP_X_LIVEWIRE' => '1'])->assertStatus(419);
        $this->visit($cookie, ['HTTP_ACCEPT' => 'application/json'])->assertForbidden();
    }

    public function test_a_made_up_forwarded_address_is_not_let_through()
    {
        $this->visit(server: ['HTTP_X_FORWARDED_FOR' => '192.0.2.7'])->assertForbidden();
    }

    public function test_an_empty_request_limit_means_the_default()
    {
        config(['ig-common.human_check.requests_per_minute' => 0]);

        $this->visit($this->passCookie())->assertOk();
    }

    public function test_an_application_setting_only_exceptions_keeps_the_other_defaults()
    {
        config(['ig-common.human_check' => ['except' => ['hook']]]);
        (new CommonServiceProvider($this->app))->register();

        $this->assertSame(['hook'], config('ig-common.human_check.except'));
        $this->assertSame(1440, config('ig-common.human_check.minutes'));
    }

    public function test_it_is_off_by_default()
    {
        $defaults = (require __DIR__ . '/../../../config/ig-common.php')['human_check'];
        $this->assertFalse($defaults['enabled']);
    }

    public function test_the_privacy_section_names_cloudflare_only_with_the_check_on()
    {
        $this->assertStringContainsString('Cloudflare', view('ig-common::privacy.sections.sharing')->render());

        config(['ig-common.human_check.enabled' => false]);
        $this->assertStringNotContainsString('Cloudflare', view('ig-common::privacy.sections.sharing')->render());
    }
}
