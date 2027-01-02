<?php

namespace Tests\Unit\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use InternetGuru\LaravelCommon\CommonServiceProvider;
use InternetGuru\LaravelCommon\Support\AttackSignals;
use InternetGuru\LaravelCommon\Support\SafeMode;
use InternetGuru\LaravelCommon\Support\Throttle;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AttackSignalsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $shared = ['limit' => 1, 'per' => 3600, 'scope' => 'shared', 'mode' => 'enforce'];
        config([
            'ig-common.safe.auto' => 'on',
            'ig-common.throttle.mode' => 'enforce',
            'ig-common.throttle.budgets' => ['failed' => $shared, 'sent' => $shared, 'own' => ['limit' => 1, 'per' => 60]],
        ]);
        $this->travelTo('2027-01-01 12:00 UTC');
    }

    protected function tearDown(): void
    {
        SafeMode::switchOff();
        parent::tearDown();
    }

    public function test_two_spent_shared_limits_turn_it_on_for_an_hour()
    {
        Throttle::hit('failed');
        $this->assertFalse(SafeMode::active());

        Throttle::hit('sent');
        $this->assertSame('2027-01-01T13:00:00Z', SafeMode::until()?->toIso8601ZuluString());

        $this->travel(61)->minutes();
        $this->assertFalse(SafeMode::active());
        Throttle::hit('failed');
        Throttle::hit('sent');
        $this->assertTrue(SafeMode::active());
    }

    public function test_shared_limits_spent_over_an_hour_apart_do_not_count_together()
    {
        Throttle::hit('failed');
        $this->travel(61)->minutes();
        Throttle::hit('sent');

        $this->assertFalse(SafeMode::active());
    }

    public function test_more_than_a_hundred_blocked_visitors_turn_it_on()
    {
        $this->blockVisitors(100);
        $this->blockVisitors(100);
        $this->assertFalse(SafeMode::active());

        $this->blockVisitors(101);
        $this->assertTrue(SafeMode::active());
    }

    public function test_visitors_of_another_ten_minutes_do_not_count_together()
    {
        $this->blockVisitors(100);
        $this->travel(10)->minutes();
        $this->blockVisitors(100);

        $this->assertFalse(SafeMode::active());
    }

    public function test_visitors_a_limit_only_logs_are_not_blocked()
    {
        config(['ig-common.throttle.mode' => 'log']);
        $this->blockVisitors(101);

        $this->assertFalse(SafeMode::active());
    }

    #[DataProvider('recaptchaChecks')]
    public function test_mostly_refused_recaptcha_checks_turn_it_on(int $passed, int $refused, bool $expected)
    {
        $this->checkVisitors($passed, $refused);

        $this->assertSame($expected, SafeMode::active());
    }

    public static function recaptchaChecks(): array
    {
        return [
            'too few checks' => [0, 49, false],
            'all refused' => [0, 50, true],
            'half refused' => [25, 25, false],
            'over half refused' => [25, 26, true],
        ];
    }

    public function test_one_visitor_failing_recaptcha_again_and_again_does_not_turn_it_on()
    {
        for ($i = 0; $i < 60; $i++) {
            AttackSignals::recaptchaChecked(refused: true);
        }

        $this->assertFalse(SafeMode::active());
    }

    public function test_a_limit_and_its_part_are_one_sign()
    {
        $shared = ['limit' => 1, 'per' => 3600, 'scope' => 'shared', 'mode' => 'enforce'];
        config(['ig-common.throttle.budgets.sent-new' => $shared]);

        Throttle::hit('sent');
        Throttle::hit('sent-new');
        $this->assertFalse(SafeMode::active());

        Throttle::hit('failed');
        $this->assertTrue(SafeMode::active());
    }

    public function test_what_safe_mode_refuses_does_not_count()
    {
        SafeMode::switchOn(now()->addMinute());
        Throttle::hit('failed');
        $this->blockVisitors(101);
        $this->checkVisitors(0, 50);

        $this->travel(2)->minutes();
        Throttle::hit('sent');
        $this->blockVisitors(1);
        $this->checkVisitors(0, 1);

        $this->assertFalse(SafeMode::active());
    }

    public function test_an_application_listing_only_its_notifications_keeps_the_default()
    {
        config(['ig-common.safe' => ['essential_notifications' => []]]);
        (new CommonServiceProvider($this->app))->register();

        $this->assertSame('log', config('ig-common.safe.auto'));
    }

    public function test_log_mode_tells_once_an_hour_and_turns_nothing_on()
    {
        config(['ig-common.safe.auto' => 'log']);
        Log::spy();

        $this->blockVisitors(103);

        $this->assertFalse(SafeMode::active());
        Log::shouldHaveReceived('warning', ['Safe mode would have turned on', ['reason' => 'blocked-visitors', 'visitors' => 101]])->once();
    }

    #[DataProvider('modes')]
    public function test_modes(mixed $auto, bool $active, bool $logged)
    {
        config(['ig-common.safe.auto' => $auto]);
        Log::spy();
        $this->blockVisitors(101);

        $this->assertSame($active, SafeMode::active());
        $logged
            ? Log::shouldHaveReceived('warning')->withArgs(fn (string $message): bool => $message === 'Safe mode would have turned on')->once()
            : Log::shouldNotHaveReceived('warning', ['Safe mode would have turned on', Mockery::any()]);
    }

    public static function modes(): array
    {
        return [
            ['on', true, false], ['On', true, false], [true, true, false],
            ['off', false, false], [false, false, false],
            ['log', false, true], ['', false, true], [null, false, true],
        ];
    }

    public function test_the_reason_is_logged()
    {
        Log::spy();
        Throttle::hit('failed');
        Throttle::hit('sent');

        Log::shouldHaveReceived('warning', ['Safe mode turned on', [
            'until' => '2027-01-01T13:00:00Z', 'reason' => 'shared-limits', 'limits' => ['failed', 'sent'],
        ]])->once();
    }

    public function test_the_end_set_by_a_person_stays()
    {
        SafeMode::switchOn(now()->addMinutes(5));
        Throttle::hit('failed');
        Throttle::hit('sent');

        $this->assertSame('2027-01-01T12:05:00Z', SafeMode::until()?->toIso8601ZuluString());
    }

    public function test_turned_off_by_a_person_it_stays_off_for_the_rest_of_the_hour()
    {
        $this->blockVisitors(101);
        SafeMode::switchOff();
        $this->blockVisitors(110);
        $this->assertFalse(SafeMode::active());

        $this->travel(61)->minutes();
        $this->blockVisitors(101);
        $this->assertTrue(SafeMode::active());
    }

    public function test_an_unwritable_switch_does_not_fail_the_request()
    {
        mkdir(SafeMode::path());
        try {
            $this->blockVisitors(101);
            $this->assertTrue(Cache::has('ig-safe:triggered:on'));
        } finally {
            rmdir(SafeMode::path());
        }
    }

    private function checkVisitors(int $passed, int $refused): void
    {
        for ($i = 1; $i <= $passed + $refused; $i++) {
            request()->server->set('REMOTE_ADDR', "10.0.1.$i");
            AttackSignals::recaptchaChecked(refused: $i > $passed);
        }
    }

    private function blockVisitors(int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            $request = Request::create('/', server: ['REMOTE_ADDR' => "10.0.0.$i"]);
            Throttle::exceeded('own', $request);
            Throttle::exceeded('own', $request);
        }
    }
}
