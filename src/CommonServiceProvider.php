<?php

namespace InternetGuru\LaravelCommon;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Http\Kernel as HttpKernelContract;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Events\LocaleUpdated;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Number;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Validator as ValidatorInstance;
use InternetGuru\LaravelCommon\Console\CheckDatabase;
use InternetGuru\LaravelCommon\Console\PruneFileCache;
use InternetGuru\LaravelCommon\Console\SwitchSafeMode;
use InternetGuru\LaravelCommon\Contracts\ProvidesAppIcons;
use InternetGuru\LaravelCommon\Exceptions\Handler;
use InternetGuru\LaravelCommon\Http\Controllers\ManifestController;
use InternetGuru\LaravelCommon\Http\Middleware\CheckPostItemNames;
use InternetGuru\LaravelCommon\Http\Middleware\HumanCheck;
use InternetGuru\LaravelCommon\Http\Middleware\InjectMetaRobots;
use InternetGuru\LaravelCommon\Http\Middleware\InjectUmamiScript;
use InternetGuru\LaravelCommon\Http\Middleware\KeepOutOfHistory;
use InternetGuru\LaravelCommon\Http\Middleware\LogRequest;
use InternetGuru\LaravelCommon\Http\Middleware\PreventDuplicateSubmissions;
use InternetGuru\LaravelCommon\Http\Middleware\RefuseIllegalEmailConfiguration;
use InternetGuru\LaravelCommon\Http\Middleware\ReportImageProblems;
use InternetGuru\LaravelCommon\Http\Middleware\SecurityHeaders;
use InternetGuru\LaravelCommon\Http\Middleware\SetPrevPage;
use InternetGuru\LaravelCommon\Http\Middleware\ThrottleRequests;
use InternetGuru\LaravelCommon\Listeners\BlockEmail;
use InternetGuru\LaravelCommon\Listeners\HoldBackNotification;
use InternetGuru\LaravelCommon\Listeners\LogSentNotification;
use InternetGuru\LaravelCommon\Livewire\Messages;
use InternetGuru\LaravelCommon\Livewire\PageWatch;
use InternetGuru\LaravelCommon\Livewire\RejectMalformedPayload;
use InternetGuru\LaravelCommon\Logging\DeduplicateRepeatedRecords;
use InternetGuru\LaravelCommon\Middleware\TimezoneMiddleware;
use InternetGuru\LaravelCommon\Middleware\VerifyCsrfToken;
use InternetGuru\LaravelCommon\Models\MailLog;
use InternetGuru\LaravelCommon\Support\AppManifest;
use InternetGuru\LaravelCommon\Support\ConfigAppIcons;
use InternetGuru\LaravelCommon\Support\Helpers;
use InternetGuru\LaravelCommon\Support\LabelGroups;
use InternetGuru\LaravelCommon\Support\PhoneNumber;
use InternetGuru\LaravelCommon\Support\PrivacyPolicy;
use InternetGuru\LaravelCommon\Support\Sanitizer;
use InternetGuru\LaravelCommon\Support\ShareMenu;
use InternetGuru\LaravelCommon\Support\Uuid32;
use InternetGuru\LaravelCommon\Support\WatchedPage;
use InternetGuru\LaravelCommon\View\Components\LabelBubble;
use InternetGuru\LaravelCommon\View\Components\NoticeBar;
use InternetGuru\LaravelFeedback\FeedbackServiceProvider;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;
use Monolog\Handler\NullHandler;

class CommonServiceProvider extends ServiceProvider
{
    /** @var list<class-string> */
    protected array $webMiddleware = [
        // First of the package's middleware, so a response a later one short-circuits (429, 419) or the
        // 404 fallback still carries the headers; it only post-processes and never overrides an existing one
        SecurityHeaders::class,
        // Next, so a refused request costs nothing else, such as a slot in the duplicate check
        ThrottleRequests::class,
        RefuseIllegalEmailConfiguration::class,
        CheckPostItemNames::class,
        InjectMetaRobots::class,
        InjectUmamiScript::class,
        LogRequest::class,
        PreventDuplicateSubmissions::class,
        ReportImageProblems::class,
        SetPrevPage::class,
        TimezoneMiddleware::class,
        VerifyCsrfToken::class,
    ];

    /** Laravel's own CSRF checks, which the package's VerifyCsrfToken replaces, so signed requests get through. */
    private const FRAMEWORK_CSRF_MIDDLEWARE = [
        'Illuminate\\Foundation\\Http\\Middleware\\PreventRequestForgery',
        'Illuminate\\Foundation\\Http\\Middleware\\ValidateCsrfToken',
        'Illuminate\\Foundation\\Http\\Middleware\\VerifyCsrfToken',
    ];

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/ig-common.php', 'ig-common');

        $this->app->extend(ExceptionHandler::class, fn ($handler, $app) => new Handler($app));

        $this->registerDeprecationsChannel();
        $this->silenceLogsInUnitTests();
        $this->registerLogDeduplication();

        $this->applySqliteDefaults();
        $this->maskQueryBindings();
        $this->mergeThrottleConfig();
        $this->mergeHumanCheckConfig();
        $this->mergeSafeConfig();
        $this->switchOffThrottleInUnitTests();

        // Scoped, not singleton: the sanitizer remembers which keys it has
        // already reported this request, and scoped bindings are flushed
        // between requests under Octane.
        $this->app->scoped(Sanitizer::class);
        $this->app->scoped(LabelGroups::class);
        $this->app->scoped(ShareMenu::class);
        $this->app->scoped(WatchedPage::class);
        // Scoped: an application's icons may come from settings that change while a worker lives
        $this->app->scopedIf(ProvidesAppIcons::class, ConfigAppIcons::class);

        // Livewire attaches listeners for every registered component hook in
        // ComponentHookRegistry::boot(), so a hook registered after Livewire's
        // provider has booted is silently ignored. Booting callbacks run before
        // any provider boots, which makes this independent of discovery order.
        $this->app->booting(fn () => Livewire::componentHook(RejectMalformedPayload::class));
    }

    public function boot(): void
    {
        PhoneNumber::pinDefaultRegion();
        $this->registerMiddleware();
        // Written in the browser, so it comes unencrypted
        EncryptCookies::except([NoticeBar::COOKIE, LabelBubble::COOKIE]);
        $this->registerRoutes();
        $this->registerPrivacySections();
        $this->registerViews();
        $this->registerTranslations();
        $this->registerPublishing();
        $this->registerMigrations();
        $this->registerEvents();
        $this->registerValidationRules();
        $this->registerSanitizer();
        $this->registerMacros();
        $this->registerFeedbackFields();
        $this->registerMailLogPruning();
        $this->registerFileCachePruning();
        $this->registerDatabaseCheck();
        $this->ensureQueueIsNotSync();
    }

    private function registerFileCachePruning(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([PruneFileCache::class, SwitchSafeMode::class]);
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('ig-common:prune-file-cache')->hourly();
        });
    }

    private function registerDatabaseCheck(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([CheckDatabase::class]);
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            // A minute of its own for each application, as many share one server
            $schedule->command('ig-common:check-database')->cron(sprintf('%d * * * *', Helpers::installSeed() % 60));
        });
    }

    private function registerMailLogPruning(): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            if ((int) config('ig-common.mail_log_days') > 0) {
                $schedule->command('model:prune', ['--model' => [MailLog::class]])->daily();
            }
        });
    }

    /**
     * Define the "deprecations" log channel up front, the way Laravel's
     * HandleExceptions does on the first deprecation.
     *
     * Laravel adds it to the base application's config, but under Octane the
     * LogManager reads the request's config clone, which then lacks it: every
     * new worker logged "Log [deprecations] is not defined" through the
     * emergency logger. Defining it here puts it into every clone.
     */
    private function registerDeprecationsChannel(): void
    {
        $config = config();

        if ($config->get('logging.channels.deprecations')) {
            return;
        }

        $this->ensureNullChannel();

        $options = $config->get('logging.deprecations');
        $channel = is_array($options) ? ($options['channel'] ?? 'null') : ($options ?? 'null');

        $config->set('logging.channels.deprecations', $config->get("logging.channels.$channel"));
    }

    // The default channel writes to storage/logs, which tests share with the running application
    private function silenceLogsInUnitTests(): void
    {
        if (! $this->app->runningUnitTests()) {
            return;
        }

        $this->ensureNullChannel();
        config()->set('logging.default', 'null');
    }

    private function ensureNullChannel(): void
    {
        if (! config()->get('logging.channels.null')) {
            config()->set('logging.channels.null', [
                'driver' => 'monolog',
                'handler' => NullHandler::class,
            ]);
        }
    }

    /**
     * Tap every configured log channel so repeats of the same record collapse
     * into one entry per window.
     *
     * Done in register(), before anything can resolve a channel: LogManager
     * memoises each channel the first time it is asked for, and reads its taps
     * only at that moment.
     */
    private function registerLogDeduplication(): void
    {
        $config = config();

        if (! $config->get('ig-common.log_deduplication.enabled')) {
            return;
        }

        foreach ($config->get('logging.channels', []) as $name => $channel) {
            $taps = $channel['tap'] ?? [];

            if (in_array(DeduplicateRepeatedRecords::class, $taps, true)) {
                continue;
            }

            $taps[] = DeduplicateRepeatedRecords::class;
            $config->set("logging.channels.$name.tap", $taps);
        }
    }

    /**
     * Give every sqlite connection the busy timeout, WAL journal and IMMEDIATE
     * transactions it leaves unset, so a queue worker and a web request writing
     * at once wait for the lock instead of failing with 'database is locked'.
     *
     * Done in register(), before anything can open a connection: the pragmas
     * are applied when a connection is created.
     *
     * Skipped in unit tests: they write from one process, and a schema dump
     * that switches the journal mode cannot be loaded beside an open WAL connection.
     */
    private function applySqliteDefaults(): void
    {
        $config = config();
        $defaults = $config->get('ig-common.sqlite_defaults');

        if (! is_array($defaults) || $this->app->runningUnitTests()) {
            return;
        }

        foreach ($config->get('database.connections', []) as $name => $connection) {
            if (($connection['driver'] ?? null) !== 'sqlite') {
                continue;
            }

            foreach ($defaults as $key => $value) {
                $current = $connection[$key] ?? null;
                $unset = $current === null
                    || ($key === 'transaction_mode' && strtoupper($current) === 'DEFERRED');

                if ($unset) {
                    $config->set("database.connections.$name.$key", $value);
                }
            }
        }
    }

    /**
     * Done in register(), as a connection reads the option when it is created.
     *
     * Skipped in unit tests, where a failed query's values help find the cause.
     */
    private function maskQueryBindings(): void
    {
        $config = config();

        // A config cache made before the option existed lacks it, and masking stays on
        if (! $config->get('ig-common.mask_query_bindings', true) || $this->app->runningUnitTests()) {
            return;
        }

        foreach (array_keys($config->get('database.connections', [])) as $name) {
            $config->set("database.connections.$name.mask_bindings_in_exception_messages", true);
        }
    }

    /**
     * Register the feedback field definitions used by the default footer complaints form.
     * Skipped without the optional internetguru/laravel-feedback package;
     * definitions already provided by the application are left untouched.
     */
    private function registerFeedbackFields(): void
    {
        if (! class_exists(FeedbackServiceProvider::class)) {
            return;
        }

        $defaults = [
            'location' => [
                'type' => 'select',
                'validation' => 'string|max:255',
                'label_translation_key' => 'ig-common::layouts.complaints.location',
            ],
            'occurred_at' => [
                'type' => 'datetime-local',
                'validation' => 'date',
                'default_now' => true,
                'label_translation_key' => 'ig-common::layouts.complaints.occurred_at',
            ],
        ];

        $config = config();

        foreach ($defaults as $name => $definition) {
            if (! $config->has("ig-feedback.names.$name")) {
                $config->set("ig-feedback.names.$name", $definition);
            }
        }
    }

    private function registerMiddleware(): void
    {
        // Through the kernel: it overwrites the router's groups whenever it is resolved after boot, as in tests.
        $kernel = $this->app->make(HttpKernelContract::class);
        // @phpstan-ignore instanceof.alwaysTrue (only the Testbench kernel is known during analysis)
        if (! $kernel instanceof HttpKernel) {
            return;
        }

        $kernel->pushMiddleware(HumanCheck::class);

        $groups = $kernel->getMiddlewareGroups();
        $groups['web'] = array_values(array_diff($groups['web'] ?? [], self::FRAMEWORK_CSRF_MIDDLEWARE));
        $kernel->setMiddlewareGroups($groups);

        foreach ($this->webMiddleware as $middleware) {
            $kernel->appendMiddlewareToGroup('web', $middleware);
        }
    }

    private function registerRoutes(): void
    {
        // Public test pages would let anyone raise error alerts on a live site
        if (! $this->app->isProduction()) {
            Route::middleware('web')->group(__DIR__ . '/../routes/test-pages.php');
        }
        Route::middleware('web')->group(__DIR__ . '/../routes/web.php');
        $this->registerManifestRoute();
    }

    // With {locale} in its path the manifest needs no session and stays outside the web group
    private function registerManifestRoute(): void
    {
        $path = config('ig-common.app_icons.manifest_path');
        if (! is_string($path) || trim($path, '/') === '') {
            return;
        }
        $middleware = AppManifest::namesLocale() ? [KeepOutOfHistory::class] : ['web', KeepOutOfHistory::class];
        Route::get($path, ManifestController::class)
            ->where('locale', AppManifest::LOCALE_PATTERN)
            ->middleware($middleware)
            ->name('ig-common.manifest');
    }

    // The generic baseline of the privacy page: an intro on top, then the data this package itself
    // processes and the GDPR boilerplate below, leaving the lower orders for more specific sections
    // that packages and the application register.
    private function registerPrivacySections(): void
    {
        PrivacyPolicy::register('intro', 'ig-common::privacy.sections.intro', 0);
        PrivacyPolicy::register('data', 'ig-common::privacy.sections.data', 60);
        PrivacyPolicy::register('sharing', 'ig-common::privacy.sections.sharing', 70);
        PrivacyPolicy::register('security', 'ig-common::privacy.sections.security', 72);
        PrivacyPolicy::register('rights', 'ig-common::privacy.sections.rights', 80);
        PrivacyPolicy::register('changes', 'ig-common::privacy.sections.changes', 90);
        PrivacyPolicy::register('contact', 'ig-common::privacy.sections.contact', 100);
    }

    private function registerViews(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'ig-common');
        Blade::componentNamespace('InternetGuru\LaravelCommon\View\Components', 'ig');
        Livewire::component('ig-messages', Messages::class);
        Livewire::component('ig-page-watch', PageWatch::class);
    }

    private function registerTranslations(): void
    {
        $this->loadTranslationsFrom(__DIR__ . '/../lang', 'ig-common');
    }

    private function registerPublishing(): void
    {
        $this->publishes([
            __DIR__ . '/../config/ig-common.php' => config_path('ig-common.php'),
        ], 'ig-common:config');

        $this->publishes([
            __DIR__ . '/../resources/views' => resource_path('views/vendor/ig-common'),
        ], 'ig-common:views');

        $this->publishes([
            __DIR__ . '/../lang' => base_path('lang/vendor/ig-common'),
        ], 'ig-common:lang');
    }

    private function registerMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }

    private function registerEvents(): void
    {
        Event::listen(MessageSending::class, [BlockEmail::class, 'handle']);
        Event::listen(NotificationSending::class, [HoldBackNotification::class, 'handle']);
        Event::listen(NotificationSent::class, [LogSentNotification::class, 'handle']);

        Number::useLocale($this->app->getLocale());
        Event::listen(LocaleUpdated::class, fn (LocaleUpdated $event) => Number::useLocale($event->locale));
    }

    private function registerValidationRules(): void
    {
        Validator::extend('uuid32', fn ($a, $v) => Uuid32::isValid($v));
        // Translated on failure, so in the locale of the request
        Validator::replacer('uuid32', fn (string $message) => $message === 'validation.uuid32'
            ? __('ig-common::messages.validation.uuid32')
            : $message);
    }

    /**
     * Normalize every value on its way into a validator.
     *
     * Both $request->validate() and a Livewire component's $this->validate()
     * reach Illuminate\Validation\Factory::resolve(), which hands construction
     * to this closure - so one registration covers HTTP, Livewire and bare
     * validator() calls alike, with no per-call-site opt-in.
     */
    private function registerSanitizer(): void
    {
        Validator::resolver(function ($translator, $data, $rules, $messages, $attributes) {
            $component = Livewire::current();
            $component = $component instanceof Component ? $component : null;

            $changes = app(Sanitizer::class)->changes(
                $data,
                $rules,
                [],
                $component ? $this->lockedProperties($component) : []
            );

            // Before $data is updated, while it still holds what the component
            // was given: writeBackToComponent() compares against it.
            $this->writeBackToComponent($component, $changes, $data);

            $sanitizer = app(Sanitizer::class);

            foreach ($changes as $change) {
                $sanitizer->pathSet($data, $change['path'], $change['value']);
            }

            return new ValidatorInstance($translator, $data, $rules, $messages, $attributes);
        });
    }

    /**
     * Carry the sanitized values back onto the Livewire component being
     * validated.
     *
     * A component reads $this->email after validating, not the array validate()
     * returns, so without this the normalized value would be thrown away. Only
     * paths the component actually holds, still carrying the value that was
     * sanitized, are written - a validator run on some unrelated array inside a
     * component must not touch its properties.
     *
     * @param  array<int, array{path: array<int, string>, key: string, value: mixed}>  $changes
     * @param  array<string, mixed>  $original
     */
    private function writeBackToComponent(?Component $component, array $changes, array $original): void
    {
        if ($changes === [] || $component === null) {
            return;
        }

        $sanitizer = app(Sanitizer::class);
        $properties = $component->all();
        $missing = new \stdClass;

        foreach ($changes as $change) {
            $held = $sanitizer->pathGet($properties, $change['path'], $missing);

            if ($held === $missing || $held !== $sanitizer->pathGet($original, $change['path'])) {
                continue;
            }

            $sanitizer->pathSet($component, $change['path'], $change['value']);
        }
    }

    /**
     * The component's locked property names.
     *
     * A #[Locked] property cannot be written by the client, so it holds what
     * the server put there - configuration, not input. Sanitizing it would
     * rewrite the application's own values, and reporting it would bury the
     * fields that really do come from a form: laravel-model-browser alone
     * carries sixteen of them against four writable ones.
     *
     * @return array<int, string>
     */
    private function lockedProperties(Component $component): array
    {
        $locked = [];

        foreach ((new \ReflectionObject($component))->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
            if ($property->getAttributes(Locked::class) !== []) {
                $locked[] = $property->getName();
            }
        }

        return $locked;
    }

    private function registerMacros(): void
    {
        initRequestMacros();
        initStringMacros();
        initNumberMacros();
        initCarbonMacros();
        initBlueprintMacros();
    }

    private function ensureQueueIsNotSync(): void
    {
        if (config()->get('queue.default') === 'sync' && ! $this->app->runningUnitTests()) {
            throw new \Exception('Queue connection is set to sync. Please change it to a different connection.');
        }
    }

    // An application setting only its budgets keeps the package's mode and limits
    private function mergeThrottleConfig(): void
    {
        $defaults = (require __DIR__ . '/../config/ig-common.php')['throttle'];
        config(['ig-common.throttle' => array_replace_recursive($defaults, (array) config('ig-common.throttle', []))]);
    }

    // An application setting only its exceptions keeps the package's keys and limits
    private function mergeHumanCheckConfig(): void
    {
        $defaults = (require __DIR__ . '/../config/ig-common.php')['human_check'];
        config(['ig-common.human_check' => array_replace($defaults, (array) config('ig-common.human_check', []))]);
    }

    // An application listing only its essential notifications keeps the package's other keys
    private function mergeSafeConfig(): void
    {
        $defaults = (require __DIR__ . '/../config/ig-common.php')['safe'];
        config(['ig-common.safe' => array_replace($defaults, (array) config('ig-common.safe', []))]);
    }

    // A test that checks throttling switches it on again with config()
    private function switchOffThrottleInUnitTests(): void
    {
        if ($this->app->runningUnitTests()) {
            config(['ig-common.throttle.mode' => 'off']);
        }
    }
}
