<?php

namespace Tests\Unit\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use InternetGuru\LaravelCommon\Support\Throttle;
use Tests\TestCase;

class ThrottleSharedBudgetTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['ig-common.throttle.mode' => 'log', 'ig-common.throttle.budgets' => [
            'shared' => ['limit' => 2, 'per' => 60, 'scope' => 'shared', 'mode' => 'enforce'],
            'own' => ['limit' => 2, 'per' => 60, 'mode' => 'enforce'],
        ]]);
    }

    public function test_a_shared_budget_counts_all_addresses_together(): void
    {
        Throttle::hit('shared', $this->requestFrom('10.0.0.1'));
        $this->assertFalse(Throttle::isSpent('shared', $this->requestFrom('10.0.0.3')));

        Throttle::hit('shared', $this->requestFrom('10.0.0.2'));
        $this->assertTrue(Throttle::isSpent('shared', $this->requestFrom('10.0.0.3')));
    }

    public function test_another_budget_counts_each_address_apart(): void
    {
        Throttle::hit('own', $this->requestFrom('10.0.0.1'));
        Throttle::hit('own', $this->requestFrom('10.0.0.1'));

        $this->assertTrue(Throttle::isSpent('own', $this->requestFrom('10.0.0.1')));
        $this->assertFalse(Throttle::isSpent('own', $this->requestFrom('10.0.0.2')));
    }

    public function test_checking_counts_nothing(): void
    {
        foreach (range(1, 5) as $_) {
            $this->assertFalse(Throttle::isSpent('shared', $this->requestFrom('10.0.0.1')));
        }
    }

    public function test_the_window_is_not_extended_by_later_hits(): void
    {
        Throttle::hit('shared', $this->requestFrom('10.0.0.1'));
        $this->travel(40)->seconds();
        Throttle::hit('shared', $this->requestFrom('10.0.0.1'));
        $this->assertTrue(Throttle::isSpent('shared', $this->requestFrom('10.0.0.1')));

        $this->travel(21)->seconds();
        $this->assertFalse(Throttle::isSpent('shared', $this->requestFrom('10.0.0.1')));
    }

    public function test_log_mode_reports_once_and_is_never_spent(): void
    {
        config(['ig-common.throttle.budgets.shared.mode' => 'log']);
        Log::shouldReceive('warning')->once()->withArgs(fn (string $message, array $context): bool => $message === 'Request throttled'
            && $context['budget'] === 'shared' && $context['mode'] === 'log');

        foreach (range(1, 4) as $_) {
            Throttle::hit('shared', $this->requestFrom('10.0.0.1'));
        }

        $this->assertFalse(Throttle::isSpent('shared', $this->requestFrom('10.0.0.1')));
    }

    public function test_a_hit_that_cannot_get_the_lock_still_counts(): void
    {
        Sleep::fake(syncWithCarbon: true);
        // Held for longer than a hit waits
        Cache::lock('ig-throttle:shared:shared:lock', 60)->get();

        Throttle::hit('shared', $this->requestFrom('10.0.0.1'));
        Throttle::hit('shared', $this->requestFrom('10.0.0.2'));

        $this->assertTrue(Throttle::isSpent('shared', $this->requestFrom('10.0.0.3')));
    }

    private function requestFrom(string $address): Request
    {
        return Request::create('/', server: ['REMOTE_ADDR' => $address]);
    }
}
