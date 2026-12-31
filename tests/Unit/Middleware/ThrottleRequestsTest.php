<?php

namespace Tests\Unit\Middleware;

use Closure;
use Illuminate\Foundation\Auth\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use InternetGuru\LaravelCommon\CommonServiceProvider;
use InternetGuru\LaravelCommon\Support\Throttle;
use InvalidArgumentException;
use Tests\TestCase;

class ThrottleRequestsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Throttle::exemptUsing(null);

        Route::middleware('web')->group(function () {
            Route::match(['GET', 'HEAD'], '/page', fn () => 'ok')->name('page');
            Route::get('/card/{code}', fn () => 'ok')->name('card.show');
            Route::post('/form', fn () => 'ok')->name('form');
            Route::put('/form', fn () => 'ok');
            Route::post('/hook', fn () => 'ok')->name('hook');
            Route::post('/livewire-test/update', fn () => response()->json([]))->name('test-livewire.update');
        });

        config(['ig-common.throttle' => [
            'mode' => 'enforce',
            'read' => ['guest' => 2, 'user' => 4],
            'write' => ['guest' => 2, 'user' => 4],
            'except' => ['hook'],
            'budgets' => ['card-lookup' => ['limit' => 1, 'per' => 60, 'routes' => ['card.show']]],
        ]]);
    }

    protected function tearDown(): void
    {
        Throttle::exemptUsing(null);
        parent::tearDown();
    }

    public function test_it_is_off_in_unit_tests_until_a_test_switches_it_on()
    {
        $this->refreshApplication();

        $this->assertSame('off', Throttle::mode());
    }

    public function test_off_counts_nothing_even_where_a_budget_would_enforce()
    {
        config(['ig-common.throttle.mode' => 'off', 'ig-common.throttle.budgets.card-lookup.mode' => 'enforce']);
        $this->get('/card/a')->assertOk();
        $this->get('/card/b')->assertOk();

        foreach (range(1, 5) as $_) {
            $this->get('/page')->assertOk();
        }
    }

    public function test_an_application_setting_only_budgets_keeps_the_package_mode_and_limits()
    {
        config(['ig-common.throttle' => ['budgets' => ['card-lookup' => ['limit' => 30]]]]);

        Closure::bind(fn () => $this->mergeThrottleConfig(), new CommonServiceProvider($this->app), CommonServiceProvider::class)();

        $this->assertSame(120, config('ig-common.throttle.read.guest'));
        $this->assertSame(120, config('ig-common.throttle.read.user'));
        $this->assertSame(30, config('ig-common.throttle.budgets.card-lookup.limit'));
        $this->assertSame([], config('ig-common.throttle.except'));
    }

    public function test_a_guest_is_refused_once_the_read_budget_is_spent()
    {
        $this->get('/page')->assertOk();
        $this->head('/page')->assertOk();

        $this->get('/page')->assertStatus(429)->assertHeader('Retry-After');
    }

    public function test_two_guest_addresses_count_apart()
    {
        $this->get('/page');
        $this->get('/page');

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])->get('/page')->assertOk();
    }

    public function test_guests_of_one_ipv6_network_count_together()
    {
        $this->withServerVariables(['REMOTE_ADDR' => '2001:db8:1:1::1'])->get('/page')->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '2001:db8:1:1:ffff::2'])->get('/page')->assertOk();

        $this->withServerVariables(['REMOTE_ADDR' => '2001:db8:1:1::3'])->get('/page')->assertStatus(429);
        $this->withServerVariables(['REMOTE_ADDR' => '2001:db8:1:2::1'])->get('/page')->assertOk();
    }

    public function test_ipv4_guests_written_as_ipv6_count_apart()
    {
        $this->withServerVariables(['REMOTE_ADDR' => '::ffff:10.0.0.1'])->get('/page');
        $this->withServerVariables(['REMOTE_ADDR' => '::ffff:10.0.0.1'])->get('/page');

        $this->withServerVariables(['REMOTE_ADDR' => '::ffff:10.0.0.1'])->get('/page')->assertStatus(429);
        $this->withServerVariables(['REMOTE_ADDR' => '::ffff:10.0.0.2'])->get('/page')->assertOk();
    }

    public function test_a_signed_in_user_counts_on_their_own_larger_budget()
    {
        $this->get('/page');
        $this->get('/page');
        $this->actingAs($this->user());

        foreach (range(1, 4) as $_) {
            $this->get('/page')->assertOk();
        }
        $this->get('/page')->assertStatus(429);
    }

    public function test_log_mode_records_the_excess_once_and_refuses_no_one()
    {
        config(['ig-common.throttle.mode' => 'log']);
        Log::spy();

        foreach (range(1, 5) as $_) {
            $this->get('/page')->assertOk();
        }

        Log::shouldHaveReceived('warning')->once()->with('Request throttled', ['budget' => 'read', 'mode' => 'log', 'route' => 'page']);
    }

    public function test_submissions_spend_the_write_budget_not_the_read_one()
    {
        $this->post('/form', ['n' => 1])->assertOk();
        $this->put('/form', ['n' => 2])->assertOk();
        $this->post('/form', ['n' => 3])->assertStatus(429);

        $this->get('/page')->assertOk();
    }

    public function test_a_livewire_action_writes_while_typing_and_refreshing_only_read()
    {
        $this->livewire(['$commit'])->assertOk();
        $this->livewire(['$refresh'])->assertOk();
        $this->get('/page')->assertStatus(429);

        $this->livewire(['save'])->assertOk();
        $this->livewire(['watchCheck', 'save'])->assertOk();
        $this->livewire(['save'])->assertStatus(429);
    }

    public function test_background_change_checks_never_count()
    {
        foreach (range(1, 5) as $_) {
            $this->livewire(['watchCheck'])->assertOk();
        }

        $this->get('/page')->assertOk();
    }

    public function test_a_change_check_carrying_typed_values_counts_as_reading()
    {
        $this->livewire(['watchCheck'], ['name' => 'J'])->assertOk();
        $this->livewire(['watchCheck'], ['name' => 'Ja'])->assertOk();

        $this->get('/page')->assertStatus(429);
    }

    public function test_a_request_posing_as_a_change_check_elsewhere_still_counts()
    {
        $spoof = '?components[0][calls][0][method]=watchCheck';

        $this->get("/card/a$spoof", ['X-Livewire' => '1'])->assertOk();
        $this->get("/card/b$spoof", ['X-Livewire' => '1'])->assertStatus(429);

        $this->post("/form$spoof", ['n' => 1], ['X-Livewire' => '1'])->assertOk();
        $this->post("/form$spoof", ['n' => 2], ['X-Livewire' => '1'])->assertOk();
        $this->post("/form$spoof", ['n' => 3], ['X-Livewire' => '1'])->assertStatus(429);
    }

    public function test_an_unreadable_livewire_call_counts_as_an_action_rather_than_failing()
    {
        $payload = ['components' => [['calls' => [['method' => ['x' => 1]]]]]];

        $this->postJson('/livewire-test/update', $payload, ['X-Livewire' => '1'])->assertOk();
        $this->postJson('/livewire-test/update', $payload + ['n' => 1], ['X-Livewire' => '1'])->assertOk();
        $this->postJson('/livewire-test/update', $payload + ['n' => 2], ['X-Livewire' => '1'])->assertStatus(429);
    }

    public function test_an_excepted_route_never_counts()
    {
        foreach (range(1, 5) as $n) {
            $this->post('/hook', ['n' => $n])->assertOk();
        }
    }

    public function test_a_named_budget_is_spent_by_its_routes_and_in_code_alike()
    {
        $this->assertFalse(Throttle::exceeded('card-lookup', $this->guestRequest()));

        $this->get('/card/abc')->assertStatus(429);
        $this->assertTrue(Throttle::exceeded('card-lookup', $this->guestRequest()));
    }

    public function test_a_named_budget_counts_over_its_own_window()
    {
        config(['ig-common.throttle.budgets.card-lookup.per' => 10, 'ig-common.throttle.read.guest' => 10]);

        $this->get('/card/abc')->assertOk();
        $this->get('/card/abc')->assertStatus(429);
        $this->travel(11)->seconds();

        $this->get('/card/abc')->assertOk();
    }

    public function test_a_named_budget_enforces_while_read_and_write_only_log()
    {
        config(['ig-common.throttle.mode' => 'log', 'ig-common.throttle.budgets.card-lookup.mode' => 'enforce']);

        $this->get('/card/a')->assertOk();
        $this->get('/card/b')->assertStatus(429);
        foreach (range(1, 5) as $_) {
            $this->get('/page')->assertOk();
        }
    }

    public function test_code_is_refused_only_when_the_budget_is_enforced()
    {
        config(['ig-common.throttle.mode' => 'log']);
        Throttle::exceeded('card-lookup', $this->guestRequest());

        $this->assertFalse(Throttle::exceeded('card-lookup', $this->guestRequest()));
    }

    public function test_an_exemption_lets_a_request_past_the_budget_it_names()
    {
        Throttle::exemptUsing(fn (Request $request, string $budget): bool => $budget === 'card-lookup');

        $this->get('/card/abc')->assertOk();
        $this->get('/card/abc')->assertOk();
        $this->get('/card/abc')->assertStatus(429);
    }

    public function test_an_undeclared_budget_is_a_mistake_in_the_code()
    {
        $this->expectException(InvalidArgumentException::class);

        Throttle::exceeded('no-such-budget', Request::create('/'));
    }

    public function test_an_unknown_mode_is_an_error()
    {
        config(['ig-common.throttle.mode' => 'enforced']);

        $this->get('/page')->assertStatus(500);
        $this->expectExceptionMessage('Unknown throttle mode "enforced"');

        Throttle::mode();
    }

    public function test_an_empty_mode_is_an_error()
    {
        config(['ig-common.throttle.mode' => '']);
        $this->expectException(InvalidArgumentException::class);

        Throttle::mode();
    }

    public function test_an_unknown_mode_of_a_named_budget_is_an_error()
    {
        config(['ig-common.throttle.budgets.card-lookup.mode' => 'enforced']);
        $this->get('/page')->assertOk();
        $this->expectExceptionMessage('(budget card-lookup)');

        Throttle::mode('card-lookup');
    }

    public function test_a_budget_cannot_take_the_name_of_a_global_one()
    {
        config(['ig-common.throttle.budgets.read' => ['limit' => 1, 'routes' => ['page']]]);

        $this->expectException(InvalidArgumentException::class);

        Throttle::budgetsFor(Request::create('/page'));
    }

    /**
     * @param  list<string>  $methods
     * @param  array<string, string>  $updates
     */
    private function livewire(array $methods, array $updates = []): TestResponse
    {
        $calls = array_map(fn (string $method): array => ['method' => $method, 'params' => []], $methods);

        return $this->postJson(
            '/livewire-test/update',
            ['components' => [['calls' => $calls, 'updates' => $updates, 'n' => random_int(1, PHP_INT_MAX)]]],
            ['X-Livewire' => '1'],
        );
    }

    private function guestRequest(): Request
    {
        $request = Request::create('/lookup');
        $request->server->set('REMOTE_ADDR', '127.0.0.1');

        return $request;
    }

    private function user(): User
    {
        $user = new User;
        $user->forceFill(['id' => 7]);

        return $user;
    }
}
