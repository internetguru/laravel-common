<?php

namespace Tests\Unit\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use Torann\GeoIP\Location;

class PruneFileCacheTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir() . '/ig-prune-' . uniqid();
        config(['cache.stores.prune-test' => ['driver' => 'file', 'path' => $this->directory], 'cache.limiter' => 'prune-test']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);
        parent::tearDown();
    }

    public function test_expired_entries_are_deleted_and_live_ones_kept()
    {
        $store = Cache::store('prune-test');
        $store->put('ig-throttle:read:ip:10.0.0.1', 1, 60);
        $store->put('ig-throttle:read:ip:10.0.0.2', 1, 600);
        $store->forever('kept-forever', 1);
        $expired = $store->getStore()->path('ig-throttle:read:ip:10.0.0.1');
        $this->travel(120)->seconds();

        $this->artisan('ig-common:prune-file-cache')->assertSuccessful();

        $this->assertFileDoesNotExist($expired);
        $this->assertDirectoryDoesNotExist(dirname($expired));
        $this->assertSame(1, $store->get('ig-throttle:read:ip:10.0.0.2'));
        $this->assertSame(1, $store->get('kept-forever'));
    }

    public function test_only_locations_stored_as_objects_are_deleted_before_they_expire()
    {
        $store = Cache::store('prune-test');
        $location = new Location(['ip' => '8.8.8.8', 'timezone' => 'Europe/Prague']);
        $store->forever('geoip_8.8.8.8', $location);
        $store->put('geoip_8.8.4.4', $location->toArray(), 600);
        $store->forever('token', (object) ['value' => 'secret']);
        $store->forever('text', serialize($location));

        $this->artisan('ig-common:prune-file-cache')->assertSuccessful();

        $this->assertNull($store->get('geoip_8.8.8.8'));
        $this->assertSame($location->toArray(), $store->get('geoip_8.8.4.4'));
        $this->assertSame('secret', $store->get('token')->value);
        $this->assertSame(serialize($location), $store->get('text'));
    }

    public function test_a_store_without_files_is_left_alone()
    {
        $this->artisan('ig-common:prune-file-cache', ['--store' => 'array'])
            ->expectsOutputToContain('nothing to prune')
            ->assertSuccessful();
    }

    public function test_it_runs_every_hour()
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => str_contains((string) $event->command, 'ig-common:prune-file-cache'));

        $this->assertCount(1, $events);
        $this->assertSame('0 * * * *', $events->first()->expression);
    }
}
