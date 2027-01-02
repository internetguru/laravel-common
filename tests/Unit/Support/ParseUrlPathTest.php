<?php

namespace Tests\Unit\Support;

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use InternetGuru\LaravelCommon\Support\Helpers;
use Tests\TestCase;

class ParseUrlPathTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Define routes for testing
        Route::get('/', function () {})->name('home');
        Route::get('/about', function () {})->name('about');
        Route::get('/products', function () {})->name('products.index');
        Route::get('/products/{category}', function () {})->name('products.category');
        Route::get('/products/{category}/{item}', function () {})->name('products.item');
        Route::get('/admin/dashboard', function () {})->name('admin.dashboard');
    }

    public function test_parse_url_path_root()
    {
        $this->get('/');

        $result = Helpers::parseUrlPath();

        $expected = [
            [
                'uri' => '/',
                'translation' => __('navig.home'),
            ],
        ];

        $this->assertEquals($expected, $result);
    }

    public function test_parse_url_path_simple()
    {
        $this->get('/about');

        $result = Helpers::parseUrlPath();

        $expected = [
            [
                'uri' => '/',
                'translation' => __('navig.home'),
            ],
            [
                'uri' => '/about',
                'translation' => __('navig.about'),
            ],
        ];

        $this->assertEquals($expected, $result);
    }

    public function test_parse_url_path_nested()
    {
        $this->get('/products/electronics/laptops');

        $result = Helpers::parseUrlPath();

        $expected = [
            [
                'uri' => '/',
                'translation' => __('navig.home'),
            ],
            [
                'uri' => '/products',
                'translation' => __('navig.products.index'),
            ],
            [
                'uri' => '/products/electronics',
                'translation' => __('navig.products.category'),
            ],
            [
                'uri' => '/products/electronics/laptops',
                'translation' => __('navig.products.item'),
            ],
        ];

        $this->assertEquals($expected, $result);
    }

    public function test_parse_url_path_with_skip()
    {
        $this->get('/admin/dashboard');

        $result = Helpers::parseUrlPath('home', skipFirst: 1);

        // When skipFirst: 1 is used on /admin/dashboard,
        // it removes 'admin' and tries to match '/dashboard', which doesn't exist
        // So only the home route is returned
        $expected = [
            [
                'uri' => '/',
                'translation' => __('navig.home'),
            ],
        ];

        $this->assertEquals($expected, $result);
    }

    public function test_parse_url_path_non_existent_route()
    {
        $this->get('/non-existent');

        $result = Helpers::parseUrlPath();

        $expected = [
            [
                'uri' => '/',
                'translation' => __('navig.home'),
            ],
            [
                'uri' => '/error',
                'translation' => 'Error Pages',
            ],
        ];

        $this->assertEquals($expected, $result);
    }

    public function test_a_page_behind_an_ability_without_a_model_is_listed()
    {
        Gate::define('manage-settings', fn (?User $user) => true);
        Gate::define('see-nothing', fn (?User $user) => false);
        Route::get('/settings', fn () => '')->name('settings')->middleware('can:manage-settings');
        Route::get('/settings/secret', fn () => '')->name('settings.secret')->middleware('can:see-nothing');
        $this->get('/settings/secret');

        $this->assertSame(['/', '/settings', ''], array_column(Helpers::parseUrlPath(), 'uri'));
    }

    public function test_an_ability_gets_every_model_of_the_route()
    {
        Gate::define('see-item', fn (?User $user, string $category, string $item) => "$category/$item" === 'food/soup');
        Route::get('/menu/{category}/{item}', fn () => '')->name('menu.item')->middleware('can:see-item,category,item');
        $this->get('/menu/food/soup');

        $this->assertSame(['/', '/menu/food/soup'], array_column(Helpers::parseUrlPath(), 'uri'));
    }
}
