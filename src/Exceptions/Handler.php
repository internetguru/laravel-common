<?php

namespace InternetGuru\LaravelCommon\Exceptions;

use GuzzleHttp\Exception\ResponseTimeoutException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Container\BoundMethod;
use Illuminate\Container\Util;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Client\ConnectionException as HttpClientConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use InternetGuru\LaravelCommon\Support\WatchRequest;
use Livewire\Exceptions\ComponentNotFoundException;
use Livewire\Exceptions\EventHandlerDoesNotExist;
use Livewire\Exceptions\LivewireReleaseTokenMismatchException;
use Livewire\Exceptions\MaxNestingDepthExceededException;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Exceptions\PayloadTooLargeException;
use Livewire\Exceptions\PublicPropertyNotFoundException;
use Livewire\Exceptions\TooManyCallsException;
use Livewire\Exceptions\TooManyComponentsException;
use Livewire\Features\SupportComputed\CannotCallComputedDirectlyException;
use Livewire\Features\SupportEvents\SupportEvents;
use Livewire\Features\SupportFileUploads\MissingFileUploadsTraitException;
use Livewire\Features\SupportLifecycleHooks\DirectlyCallingLifecycleHooksNotAllowedException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportReactiveProps\CannotMutateReactivePropException;
use Livewire\ImplicitlyBoundMethod;
use Livewire\Mechanisms\HandleComponents\CorruptComponentPayloadException;
use Livewire\Mechanisms\HandleComponents\HandleComponents;
use Livewire\Wrapped;
use Psr\Http\Client\NetworkExceptionInterface;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;
use TypeError;

class Handler extends ExceptionHandler
{
    private const LIVEWIRE_SOURCE = '/livewire/livewire/src/';

    /**
     * Livewire's own vocabulary for "the client sent something structurally
     * invalid". None of these can be produced by a browser driving the UI, so
     * on a live site they are scanner traffic rather than application bugs.
     *
     * Livewire's developer-facing exceptions (missing validation rules, missing
     * layout, multiple root elements) are deliberately absent: those are real
     * bugs and must keep reporting.
     *
     * @var array<int, class-string>
     */
    private const MALFORMED_PAYLOAD_EXCEPTIONS = [
        BotPayloadException::class,
        CannotCallComputedDirectlyException::class,
        CannotMutateReactivePropException::class,
        CannotUpdateLockedPropertyException::class,
        ComponentNotFoundException::class,
        CorruptComponentPayloadException::class,
        DirectlyCallingLifecycleHooksNotAllowedException::class,
        EventHandlerDoesNotExist::class,
        LivewireReleaseTokenMismatchException::class,
        MaxNestingDepthExceededException::class,
        MethodNotFoundException::class,
        MissingFileUploadsTraitException::class,
        PayloadTooLargeException::class,
        PublicPropertyNotFoundException::class,
        TooManyCallsException::class,
        TooManyComponentsException::class,
    ];

    protected $dontReport = [
        DbReadOnlyException::class,
    ];

    public function register()
    {
        $this->renderable(function (Throwable $e, Request $request) {

            // a guest's background watch check gets a plain 401, not the login page: the browser then reloads
            if ($e instanceof AuthenticationException) {
                return $request->hasHeader('X-Livewire') && WatchRequest::failsQuietly($request) ? response('', 401) : null;
            }

            // handle ValidationException
            if ($e instanceof ValidationException) {
                return;
            }

            // a Livewire component request failing should render the same styled
            // error page as a normal request, not a JSON payload or a redirect -
            // the frontend swaps it in in place of Livewire's default error overlay
            $isLivewireRequest = $request->hasHeader('X-Livewire');

            // a background watch check or a closed notice is settled in the browser; nothing is flashed for the next page
            if ($isLivewireRequest && WatchRequest::failsQuietly($request)) {
                return response('', match (true) {
                    $e instanceof HttpExceptionInterface => $e->getStatusCode(),
                    $e instanceof DbReadOnlyException => 503,
                    default => 500,
                });
            }

            if ($e instanceof DbReadOnlyException) {
                if ($isLivewireRequest) {
                    return $this->flashErrorAndReload($e->getMessage(), 503);
                }

                if ($request->expectsJson()) {
                    return response()->json(['message' => $e->getMessage()], 503);
                }

                return $this->back()->withErrors($e->getMessage());
            }

            // do not process any exception in testing mode, except an HTTP error page: Laravel's
            // own error views translate keys the translator throws on while debugging
            if (app()->environment('testing')) {
                if ($e instanceof HttpExceptionInterface && ! $request->expectsJson()) {
                    return $this->errorPage($request, $e, $e->getStatusCode());
                }

                return;
            }

            $statusCode = match (true) {
                $e instanceof HttpExceptionInterface => $e->getStatusCode(),
                // the client's mistake, not a crash; not 419, whose reload would repeat a call made on load forever
                $isLivewireRequest && $this->isMalformedLivewirePayload($e) => 400,
                default => 500,
            };

            // Explicitly render Laravel's debug page when in debug mode
            if (app()->hasDebugModeEnabled()) {
                dd($e);
            }

            // connection error from remote server, e.g. dns not resolved or timeout
            if ($this->isConnectionError($e)) {
                if ($isLivewireRequest) {
                    return $this->errorPage($request, $e, 500, 'connection_error');
                }

                if ($request->expectsJson()) {
                    return response()->json(['message' => __('ig-common::errors.connection_error')], 500);
                }

                return $this->back()->withErrors(__('ig-common::errors.connection_error'));
            }

            // throttle handling
            if ($statusCode == 429) {
                $headers = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];

                // The page, not a reload: a component that calls an action on load would be refused again at once
                if ($isLivewireRequest) {
                    return $this->errorPage($request, $e, 429);
                }

                if ($request->expectsJson()) {
                    return response()->json(['message' => __('ig-common::errors.ratelimit')], 429, $headers);
                }

                // Sending a page view back would count it again, so it gets the page saying when to retry
                if ($request->isMethodSafe()) {
                    return $this->errorPage($request, $e, 429);
                }

                return $this->back()->withErrors([__('ig-common::errors.ratelimit')])->withHeaders($headers);
            }

            // expired session
            if ($statusCode == 419) {
                if ($isLivewireRequest) {
                    return $this->flashErrorAndReload(__('ig-common::errors.session_expired'), 419);
                }

                if ($request->expectsJson()) {
                    return response()->json(['message' => __('ig-common::errors.session_expired')], 419);
                }

                return $this->back()->withErrors(__('ig-common::errors.session_expired'));
            }

            // global error
            if ($request->expectsJson() && ! $isLivewireRequest) {
                return response()->json(['message' => $this->jsonMessage($e, $statusCode)], $statusCode);
            }

            return $this->errorPage($request, $e, $statusCode);
        });
    }

    // Guzzle 8 tells a failed connection, a timeout before the response and one while reading it apart
    private function isConnectionError(Throwable $e): bool
    {
        return $e instanceof NetworkExceptionInterface
            || $e instanceof ResponseTimeoutException
            || $e instanceof HttpClientConnectionException;
    }

    // An unexpected error's own message may tell a query, a path or a class, which belong only to the log
    private function jsonMessage(Throwable $e, int $statusCode): string
    {
        return $statusCode < 500 || ($e instanceof ShownHttpException && $e->getMessage() !== '')
            ? $e->getMessage()
            : __('ig-common::errors.' . ($statusCode === 503 ? '503_message' : '500_message'));
    }

    /**
     * Flash the error for a transient, retryable failure on a Livewire request
     * and return a bare response: the frontend reloads the page, which re-runs
     * the middleware stack (fresh csrf token, auth redirect when needed) and
     * shows the flashed message via the messages component.
     */
    private function flashErrorAndReload(string $message, int $statusCode): JsonResponse
    {
        session()->flash('errors', (new ViewErrorBag)->put('default', new MessageBag(['error' => [$message]])));

        return response()->json(['message' => $message], $statusCode);
    }

    /**
     * Render the shared self-contained error page for a given status code.
     */
    private function errorPage(Request $request, Throwable $e, int $statusCode, ?string $messageKey = null): Response
    {
        $key = in_array($statusCode, [400, 401, 402, 403, 404, 419, 429, 500, 503]) ? (string) $statusCode : 'unknown';
        $locale = $statusCode >= 500 ? $this->serverErrorLocale($request) : app()->getLocale();

        // Left without a Content-Type until the kernel prepares it, so the web middleware inject no scripts into the page
        $response = response()->view(
            'ig-common::errors.page',
            [
                'locale' => $locale,
                'code' => $statusCode,
                'title' => __("ig-common::errors.$key", [], $locale),
                'message' => $e instanceof ShownHttpException && $e->getMessage() !== ''
                    ? $e->getMessage()
                    : __('ig-common::errors.' . ($messageKey ?? "{$key}_message"), [], $locale),
                'home' => $statusCode === 503 ? null : __('ig-common::errors.home', [], $locale),
                'refresh' => $statusCode === 503 ? __('ig-common::errors.503_refresh', [], $locale) : null,
            ],
            $statusCode,
        );

        $headers = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];
        if (in_array($statusCode, [429, 503], true) && isset($headers['Retry-After'])) {
            $response->header('Retry-After', (string) $headers['Retry-After']);
        }

        return $response;
    }

    // A server error may come before the locale middleware, so it follows the browser, falling back to English
    private function serverErrorLocale(Request $request): string
    {
        $languages = array_unique(['en', ...array_keys((array) config('languages'))]);
        $available = array_values(array_filter($languages, fn (string $locale) => Lang::hasForLocale('ig-common::errors.500', $locale)));

        // Slovak readers get Czech when Slovak is not offered
        if (in_array('cs', $available, true) && ! in_array('sk', $available, true)) {
            $locale = $request->getPreferredLanguage([...$available, 'sk']);

            return $locale === 'sk' ? 'cs' : ($locale ?? 'en');
        }

        return $request->getPreferredLanguage($available) ?? 'en';
    }

    /**
     * Keep malformed Livewire payloads out of the error channel.
     *
     * They are logged at debug rather than dropped, so a false positive - or a
     * genuine Livewire bug that happens to look like one - stays diagnosable
     * without paging anyone.
     */
    public function report(Throwable $e): void
    {
        if ($this->isMalformedLivewirePayload($e)) {
            // a visitor can cause a refused argument too, e.g. by clearing a number field, so it stays visible
            $level = $this->isRefusedActionCall($e->getPrevious() ?? $e) ? 'warning' : 'debug';
            Log::log($level, 'Discarded malformed Livewire payload: ' . $e->getMessage(), [
                'exception' => $e::class,
                'origin' => $e->getFile() . ':' . $e->getLine(),
            ]);

            return;
        }

        parent::report($e);
    }

    /**
     * Classify an exception by where it came from rather than by its message.
     *
     * Matching messages never converges: one injected value reaches a different
     * downstream function on every request, so each fuzzing round mints a new
     * string. These two rules are closed sets instead.
     */
    private function isMalformedLivewirePayload(Throwable $e): bool
    {
        foreach (self::MALFORMED_PAYLOAD_EXCEPTIONS as $class) {
            if ($e instanceof $class) {
                return true;
            }
        }

        // Livewire processes the client payload - expanding form-object updates,
        // resolving synthesizers, hydrating properties - before any application
        // code runs. A raw PHP Error raised in there is the payload being
        // malformed, not a bug in this application: our own bugs surface in
        // app/ and resources/views/, which RejectMalformedPayload shields by
        // refusing the bad value at the point of entry.
        if ($e instanceof \Error && $this->isRaisedByLivewire($e)) {
            return true;
        }

        if ($this->isUnknownSynthesizerKey($e) || $this->isRefusedActionCall($e)) {
            return true;
        }

        // Livewire and Ignition both wrap the original cause.
        return $e->getPrevious() !== null && $this->isMalformedLivewirePayload($e->getPrevious());
    }

    /**
     * Raised inside Livewire, or inside a vendor library Livewire called
     * directly - a synthesizer passes the value straight on, as CarbonSynth
     * hands an array to the Carbon constructor, which rejects it.
     *
     * The callee must live in vendor/, so an application hook that Livewire
     * calls, such as updatedFoo(), still reports its own errors.
     */
    private function isRaisedByLivewire(\Error $e): bool
    {
        if (str_contains($e->getFile(), self::LIVEWIRE_SOURCE)) {
            return true;
        }

        return str_contains($e->getFile(), '/vendor/')
            && str_contains($e->getTrace()[0]['file'] ?? '', self::LIVEWIRE_SOURCE);
    }

    // Livewire throws a plain Exception here, and only for a key read from the payload; an unsupported
    // property type of our own fails in findByTarget() instead and still reports
    private function isUnknownSynthesizerKey(Throwable $e): bool
    {
        return str_contains($e->getFile(), self::LIVEWIRE_SOURCE)
            && ($e->getTrace()[0]['function'] ?? '') === 'findByKey';
    }

    // A missing or mistyped argument stops the call before the action runs; an error inside the action still reports
    private function isRefusedActionCall(Throwable $e): bool
    {
        $trace = $e->getTrace();
        $origin = $trace[0] ?? [];

        $isRefused = match (true) {
            $e instanceof BindingResolutionException => ($origin['function'] ?? '') === 'addDependencyForCallParameter',
            $e instanceof TypeError => str_ends_with($origin['file'] ?? '', '/Container/BoundMethod.php')
                && str_contains($e->getMessage(), "::{$origin['function']}(): Argument #"),
            default => false,
        };

        return $isRefused && $this->isCalledByClient($trace);
    }

    /**
     * Livewire calls mount() and the other hooks the same way, but their arguments come from our own code.
     *
     * @param  list<array<string, mixed>>  $trace
     */
    private function isCalledByClient(array $trace): bool
    {
        $index = 1;
        while (in_array($trace[$index]['class'] ?? '', [BoundMethod::class, ImplicitlyBoundMethod::class, Util::class], true)) {
            $index++;
        }

        // Anything else in between is our own code calling the container, such as an action running a job
        if (($trace[$index]['class'] ?? '') !== Wrapped::class) {
            return false;
        }

        $caller = $trace[$index + 1] ?? [];

        return in_array([$caller['class'] ?? '', $caller['function'] ?? ''], [
            [HandleComponents::class, 'callMethods'],
            [SupportEvents::class, 'call'],
        ], true);
    }

    private function back(): RedirectResponse
    {
        return session('prevPage')
            ? redirect(session('prevPage'))->withInput()
            : redirect()->back()->withInput();
    }
}
