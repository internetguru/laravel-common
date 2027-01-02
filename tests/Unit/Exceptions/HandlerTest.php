<?php

namespace Tests\Unit\Exceptions;

use Carbon\Carbon;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\NetworkTimeoutException;
use GuzzleHttp\Exception\ResponseTimeoutException;
use GuzzleHttp\Psr7\Response;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;
use InternetGuru\LaravelCommon\Exceptions\BotPayloadException;
use InternetGuru\LaravelCommon\Exceptions\DbReadOnlyException;
use InternetGuru\LaravelCommon\Exceptions\Handler;
use InternetGuru\LaravelCommon\Exceptions\ShownHttpException;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Exceptions\ComponentNotFoundException;
use Livewire\Exceptions\MissingRulesException;
use Livewire\Features\SupportFileUploads\MissingFileUploadsTraitException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleComponents\CorruptComponentPayloadException;
use Livewire\Mechanisms\HandleComponents\Synthesizers\CarbonSynth;
use Livewire\Mechanisms\HandleSynths\HandleSynths;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Spatie\LaravelIgnition\Exceptions\ViewException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class HandlerTest extends TestCase
{
    private Handler $handler;

    private Request $request;

    protected function setUp(): void
    {
        parent::setUp();
        $this->handler = app(Handler::class);
        $this->request = new Request;

        View::addNamespace('ig-common', __DIR__ . '/../../../resources/views');
        View::addNamespace('common', __DIR__ . '/../../../resources/views');

        if (! is_dir(__DIR__ . '/../../stubs/layouts')) {
            mkdir(__DIR__ . '/../../stubs/layouts', 0777, true);
        }

        file_put_contents(__DIR__ . '/../../stubs/layouts/empty.blade.php', '');

        app('translator')->addNamespace('ig-common', __DIR__ . '/../../../lang');

        View::getFinder()->flush();
    }

    public function test_db_read_only_exception_with_json_response()
    {
        $e = new DbReadOnlyException('Database is read-only');
        $this->request->headers->set('Accept', 'application/json');

        $response = $this->handler->render($this->request, $e);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(503, $response->getStatusCode());
        $this->assertEquals(['message' => 'Database is read-only'], $response->getData(true));
    }

    public function test_authentication_exception()
    {
        $e = new AuthenticationException;
        $this->request->headers->set('Accept', 'application/json');

        $response = $this->handler->render($this->request, $e);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(401, $response->getStatusCode());
        $this->assertEquals(['message' => 'Unauthenticated.'], $response->getData(true));
    }

    public function test_validation_exception()
    {
        $e = ValidationException::withMessages(['field' => ['Invalid input']]);
        $this->request->headers->set('Accept', 'application/json');

        $response = $this->handler->render($this->request, $e);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(422, $response->getStatusCode());
        $this->assertEquals([
            'message' => 'Invalid input',
            'errors' => ['field' => ['Invalid input']],
        ], $response->getData(true));
    }

    public function test_connect_exception_with_json_response()
    {
        $guzzleRequest = new \GuzzleHttp\Psr7\Request('GET', 'http://example.com');
        $e = new ConnectException('Could not connect', $guzzleRequest);
        $this->request->headers->set('Accept', 'application/json');

        $response = $this->handler->render($this->request, $e);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(500, $response->getStatusCode());
        $this->assertArrayHasKey('message', $response->getData(true));
    }

    public function test_throttle_exception_with_json_response()
    {
        $e = new HttpException(429);
        $this->request->headers->set('Accept', 'application/json');

        $response = $this->handler->render($this->request, $e);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(429, $response->getStatusCode());
        $this->assertArrayHasKey('message', $response->getData(true));
    }

    public function test_session_expired_with_json_response()
    {
        $e = new HttpException(419);
        $this->request->headers->set('Accept', 'application/json');

        $response = $this->handler->render($this->request, $e);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(419, $response->getStatusCode());
        $this->assertArrayHasKey('message', $response->getData(true));
    }

    public function test_generic_exception_with_json_response()
    {
        $e = new HttpException(500, 'Internal Server Error');
        $this->request->headers->set('Accept', 'application/json');

        $response = $this->handler->render($this->request, $e);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(500, $response->getStatusCode());
        $this->assertEquals(['message' => 'Internal Server Error'], $response->getData(true));
    }

    public function test_known_http_exception_with_html_response()
    {
        app()['env'] = 'production';

        $e = new HttpException(404);
        $response = $this->handler->render($this->request, $e);

        $this->assertEquals(404, $response->getStatusCode());
        $this->assertStringContainsString('404', $response->getContent());

        app()['env'] = 'testing';
    }

    public function test_http_exception_renders_the_error_page_while_testing_even_in_debug_mode()
    {
        config(['app.debug' => true]);

        $response = $this->handler->render($this->request, new HttpException(403));

        $this->assertEquals(403, $response->getStatusCode());
        $this->assertStringContainsString('403 ' . __('ig-common::errors.403'), $response->getContent());
    }

    public function test_http_exception_in_a_livewire_request_renders_the_error_page_while_testing()
    {
        config(['app.debug' => true]);
        $this->request->headers->set('X-Livewire', 'true');

        $response = $this->handler->render($this->request, new HttpException(403));

        $this->assertEquals(403, $response->getStatusCode());
        $this->assertStringContainsString('403 ' . __('ig-common::errors.403'), $response->getContent());
    }

    public function test_a_failed_background_check_answers_with_its_status_alone()
    {
        $this->request->headers->set('X-Livewire', 'true');
        $this->request->merge(['components' => [['calls' => [['method' => 'watchRefresh']]]]]);

        $notFound = $this->handler->render($this->request, new HttpException(404));
        $readOnly = $this->handler->render($this->request, new DbReadOnlyException('Database is read-only'));

        $this->assertSame([404, ''], [$notFound->getStatusCode(), $notFound->getContent()]);
        $this->assertSame([503, ''], [$readOnly->getStatusCode(), $readOnly->getContent()]);
        $this->assertFalse(session()->has('errors'));
    }

    public function test_a_closed_notice_with_an_expired_token_flashes_nothing_even_while_debugging()
    {
        app()['env'] = 'local';
        config(['app.debug' => true]);
        $this->request->headers->set('X-Livewire', 'true');
        $this->request->merge(['components' => [['calls' => [['method' => 'removeMessageQuietly']]]]]);

        $response = $this->handler->render($this->request, new HttpException(419, 'CSRF token mismatch.'));

        $this->assertSame([419, ''], [$response->getStatusCode(), $response->getContent()]);
        $this->assertFalse(session()->has('errors'));
    }

    public function test_a_guests_background_check_gets_a_plain_401_rather_than_the_login_page()
    {
        $this->request->headers->set('X-Livewire', 'true');
        $this->request->merge(['components' => [['calls' => [['method' => 'watchHasChanged']]]]]);

        $response = $this->handler->render($this->request, new AuthenticationException);

        $this->assertSame([401, ''], [$response->getStatusCode(), $response->getContent()]);
    }

    public function test_a_guests_own_livewire_action_still_goes_to_the_login_page()
    {
        $this->request->headers->set('X-Livewire', 'true');
        $this->request->merge(['components' => [['calls' => [['method' => 'save']]]]]);
        $this->app['router']->get('/login', fn () => '')->name('login');
        $this->app['router']->getRoutes()->refreshNameLookups();

        $response = $this->handler->render($this->request, new AuthenticationException);

        $this->assertInstanceOf(RedirectResponse::class, $response);
    }

    public function test_other_exceptions_are_left_to_laravel_while_testing()
    {
        $response = $this->handler->render($this->request, new RuntimeException('Boom'));

        $this->assertStringNotContainsString(__('ig-common::errors.500'), $response->getContent());
    }

    public function test_unknown_http_exception_with_html_response()
    {
        app()['env'] = 'production';

        $e = new HttpException(418);
        $response = $this->handler->render($this->request, $e);

        $this->assertEquals(418, $response->getStatusCode());
        $this->assertStringContainsString('418', $response->getContent());

        app()['env'] = 'testing';
    }

    public function test_multiple_http_status_codes_html_response()
    {
        app()['env'] = 'production';

        foreach ([401, 402, 403, 500, 503] as $code) {
            $e = new HttpException($code);
            $response = $this->handler->render($this->request, $e);

            $this->assertEquals($code, $response->getStatusCode());
            $this->assertStringContainsString((string) $code, $response->getContent());
        }

        app()['env'] = 'testing';
    }

    public function test_every_error_page_is_the_self_contained_page()
    {
        app()['env'] = 'production';

        foreach ([404, 418, 500, 502, 503] as $code) {
            $response = $this->handler->render($this->request, new HttpException($code));

            $this->assertSame('ig-common::errors.page', $response->original->name(), "$code is not the error page");
            $this->assertMatchesRegularExpression("~<h1>$code [^<]+</h1>~", $response->getContent());
            $this->assertFalse($response->headers->has('Content-Type'), "$code would get the web middleware's scripts");
            $this->assertFalse($response->headers->has('Refresh'));
        }

        app()['env'] = 'testing';
    }

    public function test_only_the_503_page_refreshes_in_the_background()
    {
        app()['env'] = 'production';

        $unavailable = $this->handler->render($this->request, new HttpException(503))->getContent();
        $this->assertStringContainsString('data-testid="ig-error-refresh"', $unavailable);
        $this->assertStringContainsString('<noscript><meta http-equiv="refresh" content="30"></noscript>', $unavailable);
        $this->assertStringNotContainsString(__('ig-common::errors.home'), $unavailable);
        $this->assertStringContainsString(__('ig-common::errors.503_refresh'), $unavailable);

        foreach ([404, 500] as $code) {
            $content = $this->handler->render($this->request, new HttpException($code))->getContent();
            $this->assertStringNotContainsString('ig-error-refresh', $content);
            $this->assertStringNotContainsString('http-equiv="refresh"', $content);
            $this->assertStringContainsString(__('ig-common::errors.home'), $content);
            $this->assertStringNotContainsString(__('ig-common::errors.503_refresh'), $content);
        }

        app()['env'] = 'testing';
    }

    public function test_the_503_page_keeps_the_retry_after_of_maintenance_mode()
    {
        app()['env'] = 'production';

        $response = $this->handler->render($this->request, new HttpException(503, '', null, ['Refresh' => 15, 'Retry-After' => 60]));

        $this->assertSame('60', $response->headers->get('Retry-After'));
        $this->assertFalse($response->headers->has('Refresh'));

        app()['env'] = 'testing';
    }

    public function test_a_server_error_follows_the_browser_language_with_english_as_the_fallback()
    {
        app()['env'] = 'production';
        app()->setLocale('cs');
        config(['languages' => ['cs' => 'Česky', 'en' => 'English', 'xx' => 'No translations']]);

        foreach (['cs-CZ,cs;q=0.9' => 'cs', 'de-DE,de;q=0.9' => 'en', 'xx' => 'en', '' => 'en'] as $header => $locale) {
            $request = new Request;
            $request->headers->set('Accept-Language', $header);

            $content = $this->handler->render($request, new HttpException(500))->getContent();

            $this->assertStringContainsString("<html lang=\"$locale\">", $content, "Accept-Language: $header");
            $this->assertStringContainsString(__('ig-common::errors.500', [], $locale), $content);
        }

        app()['env'] = 'testing';
    }

    public function test_a_server_error_is_czech_for_slovak_readers_when_the_app_offers_czech()
    {
        app()['env'] = 'production';

        $cases = [
            ['sk', ['cs', 'en'], 'cs'],
            ['sk-SK,sk;q=0.9,en;q=0.8', ['cs', 'en'], 'cs'],
            ['en,sk;q=0.9', ['cs', 'en'], 'en'],
            ['de,sk;q=0.9,en;q=0.8', ['cs', 'en'], 'cs'],
            ['sk', ['en', 'da'], 'en'],
        ];

        foreach ($cases as [$header, $languages, $locale]) {
            config(['languages' => array_fill_keys($languages, 'Language')]);
            $request = new Request;
            $request->headers->set('Accept-Language', $header);

            $content = $this->handler->render($request, new HttpException(503))->getContent();

            $this->assertStringContainsString("<html lang=\"$locale\">", $content, "Accept-Language: $header");
        }

        app()['env'] = 'testing';
    }

    public function test_a_shown_http_exception_puts_its_message_on_the_error_page()
    {
        app()['env'] = 'production';

        $response = $this->handler->render($this->request, new ShownHttpException(404, 'Cards from this series cannot be shown online.'));

        $this->assertSame(404, $response->getStatusCode());
        $this->assertStringContainsString('Cards from this series cannot be shown online.', $response->getContent());
        $this->assertStringNotContainsString(__('ig-common::errors.404_message'), $response->getContent());

        app()['env'] = 'testing';
    }

    public function test_a_plain_http_exception_message_stays_off_the_error_page()
    {
        app()['env'] = 'production';

        $content = $this->handler->render($this->request, new HttpException(404, 'Internal lookup failed'))->getContent();

        $this->assertStringNotContainsString('Internal lookup failed', $content);
        $this->assertStringContainsString(__('ig-common::errors.404_message'), $content);

        app()['env'] = 'testing';
    }

    public function test_a_shown_http_exception_without_a_message_keeps_the_default_text()
    {
        app()['env'] = 'production';

        $content = $this->handler->render($this->request, new ShownHttpException(404))->getContent();

        $this->assertStringContainsString(__('ig-common::errors.404_message'), $content);

        app()['env'] = 'testing';
    }

    public function test_a_client_error_keeps_the_locale_the_application_resolved()
    {
        app()['env'] = 'production';
        app()->setLocale('cs');
        $this->request->headers->set('Accept-Language', 'en');

        $content = $this->handler->render($this->request, new HttpException(404))->getContent();

        $this->assertStringContainsString('<html lang="cs">', $content);
        $this->assertStringContainsString(__('ig-common::errors.404', [], 'cs'), $content);

        app()['env'] = 'testing';
    }

    public function test_back_with_previous_page()
    {
        session(['prevPage' => '/previous']);

        $e = new DbReadOnlyException('Database is read-only');
        $response = $this->handler->render($this->request, $e);

        $this->assertStringEndsWith('/previous', $response->getTargetUrl());
    }

    public function test_back_without_previous_page()
    {
        session()->forget('prevPage');

        $e = new DbReadOnlyException('Database is read-only');
        $response = $this->handler->render($this->request, $e);

        $this->assertNotEmpty($response->getTargetUrl());
    }

    public function test_connect_exception_without_json_redirects_back()
    {
        app()['env'] = 'production';

        $guzzleRequest = new \GuzzleHttp\Psr7\Request('GET', 'http://example.com');
        $e = new ConnectException('Could not connect', $guzzleRequest);
        session(['prevPage' => '/previous']);

        $response = $this->handler->render($this->request, $e);

        $this->assertTrue(method_exists($response, 'getTargetUrl'));

        app()['env'] = 'testing';
    }

    public function test_a_throttled_form_submission_goes_back_with_the_error()
    {
        app()['env'] = 'production';

        $e = new HttpException(429, '', null, ['Retry-After' => 30]);
        session(['prevPage' => '/previous']);

        $response = $this->handler->render(Request::create('/contact', 'POST'), $e);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame('30', $response->headers->get('Retry-After'));

        app()['env'] = 'testing';
    }

    public function test_a_throttled_livewire_request_gets_the_429_page_rather_than_a_reload()
    {
        app()['env'] = 'production';

        $request = Request::create('/livewire/update', 'POST');
        $request->headers->set('X-Livewire', '1');
        $response = $this->handler->render($request, new HttpException(429, '', null, ['Retry-After' => 30]));

        $this->assertSame(429, $response->getStatusCode());
        $this->assertStringStartsWith('<', ltrim((string) $response->getContent()));
        $this->assertSame('30', $response->headers->get('Retry-After'));

        app()['env'] = 'testing';
    }

    public function test_a_throttled_json_request_carries_retry_after()
    {
        app()['env'] = 'production';

        $request = Request::create('/api', 'POST');
        $request->headers->set('Accept', 'application/json');
        $response = $this->handler->render($request, new HttpException(429, '', null, ['Retry-After' => 30]));

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame('30', $response->headers->get('Retry-After'));

        app()['env'] = 'testing';
    }

    public function test_a_throttled_page_view_shows_the_429_page_instead_of_going_back()
    {
        app()['env'] = 'production';

        $e = new HttpException(429, '', null, ['Retry-After' => 30]);
        session(['prevPage' => '/previous']);

        $response = $this->handler->render(Request::create('/page'), $e);

        $this->assertSame(429, $response->getStatusCode());
        $this->assertSame('30', $response->headers->get('Retry-After'));

        app()['env'] = 'testing';
    }

    public function test_session_expired_without_json_redirects_back()
    {
        app()['env'] = 'production';

        $e = new HttpException(419);
        session(['prevPage' => '/previous']);

        $response = $this->handler->render($this->request, $e);

        $this->assertTrue(method_exists($response, 'getTargetUrl'));

        app()['env'] = 'testing';
    }

    /**
     * @return array<string, array{0: \Throwable}>
     */
    public static function malformedPayloadProvider(): array
    {
        return [
            'own guard' => [new BotPayloadException('[currentYear] holds a integer, received array')],
            'tampered snapshot' => [new CorruptComponentPayloadException('order-create')],
            'unknown component' => [new ComponentNotFoundException('no-such-component')],
            'locked property' => [new CannotUpdateLockedPropertyException('location')],
            'upload without trait' => [new MissingFileUploadsTraitException(new NamedComponentStub)],
        ];
    }

    #[DataProvider('malformedPayloadProvider')]
    public function test_malformed_livewire_payloads_are_demoted_to_debug(\Throwable $e)
    {
        Log::spy();

        $this->handler->report($e);

        Log::shouldHaveReceived('log')->once()->withArgs(fn (string $level) => $level === 'debug');
        Log::shouldNotHaveReceived('error');
    }

    /**
     * A typed property with no default stayed uninitialized after hydration
     * (Livewire below 4.4.7 skipped null snapshot values for typed properties),
     * and expandConsolidatedFormObjectUpdates then read it before any update
     * hook could run. Such errors are classified by where they were raised, so
     * the test raises one there instead of depending on that Livewire bug.
     */
    public function test_a_raw_error_from_livewire_internals_is_demoted_to_debug()
    {
        $e = new \Error('Typed property UninitializedTypedPropertyStub::$anonymous must not be accessed before initialization');
        (new \ReflectionProperty(\Error::class, 'file'))->setValue($e, (new \ReflectionClass(Livewire::class))->getFileName());

        Log::spy();

        $this->handler->report($e);

        Log::shouldHaveReceived('log')->once()->withArgs(fn (string $level) => $level === 'debug');
        Log::shouldNotHaveReceived('error');
    }

    /**
     * A scanner sent `[1, [...]]` as the update of a Carbon property; Livewire
     * hydrated it before any update hook ran, and Carbon rejected the array.
     */
    public function test_an_error_raised_by_a_library_livewire_called_is_demoted_to_debug()
    {
        try {
            CarbonSynth::hydrateFromType(Carbon::class, [1, []]);
            $this->fail('Carbon accepted an array.');
        } catch (\TypeError $e) {
        }

        Log::spy();

        $this->handler->report($e);

        Log::shouldHaveReceived('log')->once()->withArgs(fn (string $level) => $level === 'debug');
        Log::shouldNotHaveReceived('error');
    }

    public function test_an_unknown_synthesizer_key_in_the_payload_is_demoted_to_debug()
    {
        $e = $this->synthesizerFailure('');

        Log::spy();

        $this->handler->report($e);

        Log::shouldHaveReceived('log')->once()->withArgs(fn (string $level) => $level === 'debug');
        Log::shouldNotHaveReceived('error');
    }

    public function test_an_unsupported_property_type_still_reports()
    {
        $e = $this->synthesizerFailure(new \SplObjectStorage);

        Log::spy();

        $this->handler->report($e);

        Log::shouldNotHaveReceived('log');
    }

    private function synthesizerFailure(mixed $keyOrTarget): \Exception
    {
        try {
            app(HandleSynths::class)->resolve($keyOrTarget, null, 'property');
        } catch (\Exception $e) {
            return $e;
        }

        $this->fail('Livewire found a synthesizer.');
    }

    public function test_a_wrapped_malformed_payload_is_recognised_through_the_cause_chain()
    {
        Log::spy();

        $this->handler->report(new ViewException('...', 0, 1, 'view.blade.php', 12, new CorruptComponentPayloadException('feedback')));

        Log::shouldHaveReceived('log')->once()->withArgs(fn (string $level) => $level === 'debug');
        Log::shouldNotHaveReceived('error');
    }

    public function test_application_exceptions_still_report()
    {
        Log::spy();

        $this->handler->report(new RuntimeException('the reservation could not be saved'));

        Log::shouldNotHaveReceived('log');
        Log::shouldHaveReceived('error')->once();
    }

    public function test_livewire_developer_errors_still_report()
    {
        Log::spy();

        $this->handler->report(new MissingRulesException(new \stdClass));

        Log::shouldNotHaveReceived('log');
        Log::shouldHaveReceived('error')->once();
    }

    public function test_an_error_raised_in_application_code_still_reports()
    {
        Log::spy();

        $this->handler->report(new \TypeError('htmlspecialchars(): Argument #1 ($string) must be of type string, array given'));

        Log::shouldNotHaveReceived('log');
        Log::shouldHaveReceived('error')->once();
    }

    /**
     * @return array<string, array{0: string, 1: array<int, mixed>, 2: string}>
     */
    public static function forgedCallProvider(): array
    {
        return [
            'missing argument' => ['share', [], 'warning'],
            'mistyped argument' => ['share', [['a']], 'warning'],
            'cleared number field' => ['count', [''], 'warning'],
            'missing event argument' => ['__dispatch', ['share-url', []], 'warning'],
            'mistyped event argument' => ['__dispatch', ['share-url', ['url' => ['a']]], 'warning'],
            'unknown event' => ['__dispatch', ['no-such-event', []], 'debug'],
        ];
    }

    /**
     * @param  array<int, mixed>  $arguments
     */
    #[DataProvider('forgedCallProvider')]
    public function test_a_livewire_call_the_component_cannot_take_gets_the_400_page_and_logs_no_error(string $method, array $arguments, string $level)
    {
        $e = $this->livewireFailure(fn () => Livewire::test(ActionStub::class)->call($method, ...$arguments));
        app()['env'] = 'production';
        config(['app.debug' => false]);
        $this->request->headers->set('X-Livewire', 'true');
        Log::spy();

        $this->handler->report($e);

        $response = $this->handler->render($this->request, $e);

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame('ig-common::errors.page', $response->original->name());
        $this->assertSame(__('ig-common::errors.400'), $response->original->getData()['title']);
        Log::shouldHaveReceived('log')->once()->withArgs(fn (string $logged) => $logged === $level);
        Log::shouldNotHaveReceived('error');
    }

    public function test_an_error_of_our_own_in_a_livewire_component_is_still_a_500_and_reports()
    {
        $failures = [
            'call inside an action' => fn () => Livewire::test(ActionStub::class)->call('failInside'),
            'operator inside an action' => fn () => Livewire::test(ActionStub::class)->call('failOnOperator', 'a'),
            'job run by an action' => fn () => Livewire::test(ActionStub::class)->call('runJob'),
            'container call by an action' => fn () => Livewire::test(ActionStub::class)->call('callThroughContainer'),
            'mount without its argument' => fn () => Livewire::test(MountStub::class),
            'mount with a mistyped argument' => fn () => Livewire::test(MountStub::class, ['id' => ['a']]),
        ];
        $exceptions = array_map($this->livewireFailure(...), $failures);
        app()['env'] = 'production';
        config(['app.debug' => false]);
        $this->request->headers->set('X-Livewire', 'true');

        Log::spy();

        foreach ($exceptions as $case => $e) {
            $this->handler->report($e);

            $this->assertSame(500, $this->handler->render($this->request, $e)->getStatusCode(), $case);
        }

        Log::shouldNotHaveReceived('log');
        Log::shouldHaveReceived('error')->times(count($failures));
    }

    public function test_a_number_sent_as_text_still_reaches_the_action()
    {
        Livewire::test(ActionStub::class)->call('count', '5')->assertSet('total', 5);
    }

    private function livewireFailure(\Closure $call): \Throwable
    {
        try {
            $call();
        } catch (\Throwable $e) {
            return $e;
        }

        $this->fail('Livewire accepted the call.');
    }
}

class ActionStub extends Component
{
    public string $url = '';

    public int $total = 0;

    #[On('share-url')]
    public function share(string $url): void
    {
        $this->url = $url;
    }

    public function count(int $number): void
    {
        $this->total = $number;
    }

    public function failInside(): void
    {
        $this->share(...[['a']]);
    }

    public function runJob(): void
    {
        dispatch_sync(new UnresolvableJobStub);
    }

    public function callThroughContainer(): void
    {
        app()->call([$this, 'count'], ['number' => 'abc']);
    }

    public function failOnOperator(string $value): void
    {
        $this->total = [] - $value;
    }

    public function render(): string
    {
        return '<div></div>';
    }
}

class UnresolvableJobStub
{
    public function handle(string $token): void {}
}

class MountStub extends Component
{
    public function mount(int $id): void {}

    public function render(): string
    {
        return '<div></div>';
    }
}

/**
 * MissingFileUploadsTraitException builds its message from the component name.
 */
class NamedComponentStub
{
    public function getName(): string
    {
        return 'order-create';
    }

    public function test_an_unexpected_error_tells_json_nothing_of_itself()
    {
        $this->app['env'] = 'production';
        config(['app.debug' => false]);
        $this->request->headers->set('Accept', 'application/json');
        $message = fn (\Throwable $e) => $this->handler->render($this->request, $e)->getData(true);

        $this->assertSame(['message' => __('ig-common::errors.500_message')], $message(new RuntimeException('SQL: select * from "users"')));
        $this->assertSame(['message' => __('ig-common::errors.503_message')], $message(new HttpException(503, 'redis at 10.0.0.5 is down')));
        $this->assertSame(['message' => 'Come back at noon.'], $message(new ShownHttpException(500, 'Come back at noon.')));
        $this->assertSame(['message' => 'Not yours.'], $message(new HttpException(403, 'Not yours.')));
    }

    #[DataProvider('guzzleTimeouts')]
    public function test_a_timeout_after_connecting_is_a_connection_error(\Throwable $e)
    {
        app()['env'] = 'production';
        session(['prevPage' => '/previous']);

        $response = $this->handler->render($this->request, $e);

        app()['env'] = 'testing';
        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(__('ig-common::errors.connection_error'), session('errors')->first());
    }

    public static function guzzleTimeouts(): array
    {
        $request = new \GuzzleHttp\Psr7\Request('GET', 'http://example.com');

        return [
            'before the response' => [new NetworkTimeoutException('Timed out', $request)],
            'while reading the response' => [new ResponseTimeoutException('Timed out', $request, new Response)],
        ];
    }
}
