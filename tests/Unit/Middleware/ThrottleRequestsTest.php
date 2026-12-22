<?php

namespace Tests\Unit\Middleware;

use Illuminate\Foundation\Auth\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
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
            Route::get('/page', fn () => 'ok')->name('page');
            Route::get('/card/{code}', fn () => 'ok')->name('card.show');
            Route::post('/form', fn () => 'ok')->name('form');
            Route::post('/hook', fn () => 'ok')->name('hook');
            Route::post('/livewire-test/update', fn () => response()->json([]))->name('livewire-test');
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

    public function test_a_guest_is_refused_once_the_read_budget_is_spent()
    {
        $this->get('/page')->assertOk();
        $this->get('/page')->assertOk();

        $this->get('/page')->assertStatus(429)->assertHeader('Retry-After');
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

    public function test_form_submissions_spend_the_write_budget_not_the_read_one()
    {
        $this->post('/form', ['n' => 1])->assertOk();
        $this->post('/form', ['n' => 2])->assertOk();
        $this->post('/form', ['n' => 3])->assertStatus(429);

        $this->get('/page')->assertOk();
    }

    public function test_a_livewire_action_writes_while_typing_only_reads()
    {
        $this->livewire(['$commit'])->assertOk();
        $this->livewire(['$commit'])->assertOk();
        $this->get('/page')->assertStatus(429);

        $this->livewire(['save'])->assertOk();
        $this->livewire(['save'])->assertOk();
        $this->livewire(['save'])->assertStatus(429);
    }

    public function test_background_change_checks_never_count()
    {
        foreach (range(1, 5) as $_) {
            $this->livewire(['watchCheck'])->assertOk();
        }

        $this->get('/page')->assertOk();
    }

    public function test_an_excepted_route_never_counts()
    {
        foreach (range(1, 5) as $n) {
            $this->post('/hook', ['n' => $n])->assertOk();
        }
    }

    public function test_a_named_budget_is_spent_by_its_routes_and_in_code_alike()
    {
        $request = Request::create('/lookup');
        $request->server->set('REMOTE_ADDR', '127.0.0.1');

        $this->assertFalse(Throttle::exceeded('card-lookup', $request));

        $this->get('/card/abc')->assertStatus(429);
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

    /**
     * @param  list<string>  $methods
     */
    private function livewire(array $methods): TestResponse
    {
        $calls = array_map(fn (string $method): array => ['method' => $method, 'params' => []], $methods);

        return $this->postJson('/livewire-test/update', ['components' => [['calls' => $calls, 'n' => random_int(1, PHP_INT_MAX)]]], ['X-Livewire' => '1']);
    }

    private function user(): User
    {
        $user = new User;
        $user->forceFill(['id' => 7]);

        return $user;
    }
}
