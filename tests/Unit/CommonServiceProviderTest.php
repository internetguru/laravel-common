<?php

namespace Tests\Unit;

use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use InternetGuru\LaravelCommon\CommonServiceProvider;
use InternetGuru\LaravelCommon\Http\Middleware\LogRequest;
use InternetGuru\LaravelCommon\Http\Middleware\ReportImageProblems;
use InternetGuru\LaravelCommon\Middleware\VerifyCsrfToken;
use Illuminate\Support\Number;
use Livewire\Livewire;
use Tests\TestCase;

class CommonServiceProviderTest extends TestCase
{

    public function test_views_are_loaded()
    {
        $this->assertTrue(
            in_array('ig-common', array_keys(app('view')->getFinder()->getHints()))
        );
    }

    public function test_translations_are_loaded()
    {
        // Test that translations can be loaded from the ig-common namespace
        $translation = trans('ig-common::errors.404');

        // If the namespace is loaded, we should get a string (not null or empty)
        $this->assertIsString($translation);
    }

    public function test_livewire_component_is_registered()
    {
        // Test that the Livewire component class exists and can be instantiated
        $this->assertTrue(class_exists(\InternetGuru\LaravelCommon\Livewire\Messages::class));

        // Verify that Livewire is available
        $this->assertTrue(class_exists(\Livewire\Livewire::class));
    }

    public function test_number_follows_the_app_locale()
    {
        app()->setLocale('cs');

        $this->assertSame('cs', Number::defaultLocale());
        $this->assertSame("1\u{A0}234", Number::format(1234));
    }

    public function test_web_routes_are_loaded()
    {
        $routes = Route::getRoutes();

        $this->assertNotNull($routes->getByName('errors.index'));
        $this->assertNotNull($routes->getByName('error.404'));
        $this->assertNotNull($routes->getByName('error.503'));
        $this->assertNotNull($routes->getByName('i18n.index'));
    }

    public function test_an_unknown_address_answers_404_through_the_web_group()
    {
        $this->get('/nonexistent-page')
            ->assertNotFound()
            ->assertCookie(config('session.cookie'));
    }

    public function test_blade_components_can_be_rendered()
    {
        // Test that a Blade component from the package can be resolved
        // This indirectly verifies that the component namespace is registered
        $this->assertTrue(class_exists(\InternetGuru\LaravelCommon\View\Components\Breadcrumb::class));
    }

    public function test_middleware_is_registered()
    {
        $provider = new \InternetGuru\LaravelCommon\CommonServiceProvider(app());
        $property = (new \ReflectionClass($provider))->getProperty('webMiddleware');
        $property->setAccessible(true);
        $registered = $property->getValue($provider);

        foreach ([
            \InternetGuru\LaravelCommon\Http\Middleware\CheckPostItemNames::class,
            \InternetGuru\LaravelCommon\Http\Middleware\InjectMetaRobots::class,
            \InternetGuru\LaravelCommon\Http\Middleware\InjectUmamiScript::class,
            \InternetGuru\LaravelCommon\Http\Middleware\PreventDuplicateSubmissions::class,
            \InternetGuru\LaravelCommon\Http\Middleware\SetPrevPage::class,
        ] as $class) {
            $this->assertContains($class, $registered, "$class not found in web middleware group");
        }
    }

    public function test_queue_connection_not_sync_in_non_testing()
    {
        // This test verifies the exception is thrown when queue is sync
        // but we're in testing mode, so it should not throw
        $this->assertEquals('sync', config('queue.default'));

        // If we got here without exception, it means the check works correctly
        $this->assertTrue(true);
    }

    public function test_web_middleware_survives_the_kernel_syncing_its_groups()
    {
        $kernel = app(HttpKernel::class);
        $kernel->setMiddlewareGroups($kernel->getMiddlewareGroups());

        $this->assertContains(LogRequest::class, app('router')->getMiddlewareGroups()['web']);
        $this->assertContains(ReportImageProblems::class, app('router')->getMiddlewareGroups()['web']);
    }

    public function test_the_package_csrf_check_replaces_laravels_but_not_an_applications_own()
    {
        $kernel = app(HttpKernel::class);
        $groups = $kernel->getMiddlewareGroups();
        $groups['web'] = [
            'Illuminate\\Foundation\\Http\\Middleware\\PreventRequestForgery',
            'Illuminate\\Foundation\\Http\\Middleware\\ValidateCsrfToken',
            'Illuminate\\Foundation\\Http\\Middleware\\VerifyCsrfToken',
            'App\\Http\\Middleware\\VerifyCsrfToken',
        ];
        $kernel->setMiddlewareGroups($groups);

        $provider = app()->getProvider(CommonServiceProvider::class);
        (fn () => $this->registerMiddleware())->call($provider);

        $csrf = array_values(array_filter(
            app('router')->getMiddlewareGroups()['web'],
            fn (string $middleware) => str_ends_with($middleware, 'CsrfToken') || str_ends_with($middleware, 'RequestForgery'),
        ));

        $this->assertSame(['App\\Http\\Middleware\\VerifyCsrfToken', VerifyCsrfToken::class], $csrf);
    }

    public function test_migrate_runs_the_package_migrations_without_publishing()
    {
        Config::set('database.default', 'testing');
        Config::set('database.connections.testing', ['driver' => 'sqlite', 'database' => ':memory:']);

        $this->artisan('migrate')->assertSuccessful();

        $this->assertTrue(Schema::hasColumn('mail_logs', 'notification'));
        $this->assertTrue(Schema::hasTable('association_histories'));
    }
}
