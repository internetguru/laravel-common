<?php

namespace Tests\Unit\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use InternetGuru\LaravelCommon\Support\SafeMode;
use InternetGuru\LaravelCommon\Support\Throttle;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SafeModeTest extends TestCase
{
    protected function tearDown(): void
    {
        SafeMode::switchOff();
        parent::tearDown();
    }

    public function test_it_is_off_by_default()
    {
        $this->assertFalse(SafeMode::active());
        $this->artisan('ig:safe')->expectsOutput('Safe mode is off.')->assertSuccessful();
    }

    public function test_the_configuration_turns_it_on()
    {
        config(['ig-common.safe.enabled' => true]);

        $this->assertTrue(SafeMode::active());
        $this->artisan('ig:safe off')->expectsOutputToContain('set by APP_SAFE')->assertSuccessful();
        $this->assertTrue(SafeMode::active());
    }

    public function test_the_command_turns_it_on_and_off()
    {
        $this->artisan('ig:safe on')->expectsOutput('Safe mode is on until it is turned off.')->assertSuccessful();
        $this->travel(10)->years();
        $this->assertTrue(SafeMode::active());

        $this->artisan('ig:safe off')->expectsOutput('Safe mode is off.')->assertSuccessful();
        $this->assertFalse(SafeMode::active());
    }

    public function test_it_turns_itself_off_after_the_given_time()
    {
        $this->artisan('ig:safe on --for=2h')->expectsOutputToContain('Safe mode is on until')->assertSuccessful();

        $this->travel(119)->minutes();
        $this->assertTrue(SafeMode::active());
        $this->travel(2)->minutes();
        $this->assertFalse(SafeMode::active());
        $this->assertNull(SafeMode::until());
    }

    public function test_the_end_is_told_in_the_time_zone_of_the_application()
    {
        config(['app.timezone' => 'Europe/Prague']);
        SafeMode::switchOn(Carbon::parse('2099-01-01 08:00', 'UTC'));

        $this->artisan('ig:safe')->expectsOutput('Safe mode is on until 2099-01-01 09:00:00 (Europe/Prague).');
    }

    public function test_clearing_the_cache_does_not_end_it()
    {
        SafeMode::switchOn();
        Cache::flush();

        $this->assertTrue(SafeMode::active());
    }

    #[DataProvider('unusableArguments')]
    public function test_unusable_arguments_change_nothing(string $arguments)
    {
        $this->artisan("ig:safe $arguments")->assertFailed();
        $this->assertFalse(SafeMode::active());
    }

    public static function unusableArguments(): array
    {
        return [['maybe'], ['on --for=2'], ['on --for=0h'], ['on --for=soon'], ['on --for=']];
    }

    #[DataProvider('limits')]
    public function test_it_halves_a_limit_but_not_below_its_floor(int $limit, ?int $floor, int $expected)
    {
        config([
            'ig-common.throttle.mode' => 'enforce',
            'ig-common.throttle.budgets.probe' => array_filter(['limit' => $limit, 'floor' => $floor], fn ($value) => $value !== null),
        ]);
        SafeMode::switchOn();

        $this->assertSame($expected, $this->attemptsAllowed('probe'));
    }

    public static function limits(): array
    {
        return [
            'half' => [10, null, 5],
            'half rounded up' => [3, null, 2],
            'the floor above half' => [10, 8, 8],
            'never looser than normal' => [4, 10, 4],
        ];
    }

    public function test_page_views_and_submissions_have_floors_of_their_own()
    {
        config(['ig-common.throttle.mode' => 'enforce', 'ig-common.throttle.read.guest' => 80, 'ig-common.throttle.write.guest' => 60]);
        SafeMode::switchOn();

        $this->assertSame(60, $this->attemptsAllowed(Throttle::READ));
        $this->assertSame(30, $this->attemptsAllowed(Throttle::WRITE));
    }

    public function test_it_enforces_what_is_only_logged_and_leaves_off_alone()
    {
        SafeMode::switchOn();

        config(['ig-common.throttle.mode' => 'log']);
        $this->assertSame('enforce', Throttle::mode());
        config(['ig-common.throttle.mode' => 'off']);
        $this->assertSame('off', Throttle::mode());
    }

    private function attemptsAllowed(string $budget): int
    {
        Cache::flush();
        $request = Request::create('/');
        for ($attempts = 0; $attempts < 200 && ! Throttle::exceeded($budget, $request); $attempts++);

        return $attempts;
    }
}
