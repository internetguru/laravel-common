<?php

namespace Tests\Unit\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use InternetGuru\LaravelCommon\Traits\HasUuid32;
use Tests\TestCase;

class Order extends Model
{
    use HasUuid32;

    public function getRouteKeyName(): string
    {
        return 'code';
    }
}

class GiftCard extends Model
{
    use HasUuid32;
}

class Voucher extends Model
{
    use HasUuid32;

    public function uuid32RouteName(): string
    {
        return 'voucher.detail';
    }

    public function uuid32Column(): string
    {
        return 'legacy';
    }
}

class HasUuid32Test extends TestCase
{
    private const CODE = '1jdmpvjz396kq71efa7pwqac7c';

    protected function setUp(): void
    {
        parent::setUp();
        Route::get('/orders/{whatever}', fn () => '')->name('orders.show');
        Route::get('/shops/{shop}/vouchers/{voucher}', fn () => '')->name('voucher.detail');
        Route::getRoutes()->refreshNameLookups();
    }

    public function test_reads_the_code_from_the_route_key_column()
    {
        $order = (new Order)->forceFill(['code' => self::CODE]);

        $this->assertSame(self::CODE, $order->uuid32());
        $this->assertSame('1JDM-PVJZ39-6KQ71E-FA7PWQ-AC7C', $order->uuid32ForHumans());
        $this->assertSame('WQ-AC7C', $order->shortUuid32ForHumans());
    }

    public function test_reads_the_code_from_an_overridden_column()
    {
        $voucher = (new Voucher)->forceFill(['legacy' => self::CODE, 'id' => 5]);

        $this->assertSame(self::CODE, $voucher->uuid32());
    }

    public function test_names_the_route_in_the_plural_by_default()
    {
        $this->assertSame('orders.show', (new Order)->uuid32RouteName());
        $this->assertSame('gift-cards.show', (new GiftCard)->uuid32RouteName());
    }

    public function test_fills_the_first_route_parameter_without_a_url_default()
    {
        URL::defaults(['shop' => 'brno']);
        $voucher = (new Voucher)->forceFill(['legacy' => self::CODE]);

        $this->assertSame(url('/shops/brno/vouchers/' . self::CODE) . '?usp=list', $voucher->uuid32Url('list'));
    }

    public function test_links_to_the_show_route_whatever_its_parameter_is_called()
    {
        $order = (new Order)->forceFill(['code' => self::CODE]);

        $this->assertSame(url('/orders/' . self::CODE) . '?usp=list', $order->uuid32Url('list'));
        $this->assertSame('http://shop.localhost/orders/' . self::CODE . '?usp=list', $order->uuid32Url('list', 'shop'));
        $this->assertSame(
            '<a href="' . e($order->uuid32Url()) . '" title="1JDM-PVJZ39-6KQ71E-FA7PWQ-AC7C"><tt>WQ-AC7C</tt></a>',
            trim($order->uuid32Link())
        );
    }
}
