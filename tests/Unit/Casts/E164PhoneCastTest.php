<?php

namespace Tests\Unit\Casts;

use Illuminate\Database\Eloquent\Model;
use InternetGuru\LaravelCommon\Casts\E164PhoneCast;
use InvalidArgumentException;
use Tests\TestCase;

class E164PhoneCastTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['ig-common.phone.default_region' => 'CZ']);
    }

    private function model(): Model
    {
        return new class extends Model
        {
            protected $guarded = [];

            protected $casts = [
                'phone' => E164PhoneCast::class,
            ];
        };
    }

    public function test_stores_input_as_e164()
    {
        $model = $this->model();
        $model->phone = '777 123 456';

        $this->assertSame('+420777123456', $model->getAttributes()['phone']);
        $this->assertSame('+420777123456', $model->phone);
    }

    public function test_stores_empty_input_as_null()
    {
        $model = $this->model();
        $model->phone = '  ';

        $this->assertNull($model->getAttributes()['phone']);
        $this->assertNull($model->phone);
    }

    public function test_refuses_input_that_is_not_a_phone_number()
    {
        $this->expectException(InvalidArgumentException::class);

        $this->model()->fill(['phone' => 'call after 5']);
    }
}
