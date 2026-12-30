<?php

namespace Tests\Unit\Support;

use Illuminate\Http\Request;
use InternetGuru\LaravelCommon\Support\Throttle;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ThrottleGuestAddressTest extends TestCase
{
    #[DataProvider('addresses')]
    public function test_a_guest_is_counted_by(?string $ip, string $counted): void
    {
        $request = Request::create('/', server: ['REMOTE_ADDR' => $ip]);

        $this->assertSame($counted, Throttle::guestAddress($request));
    }

    /** @return array<string, array{?string, string}> */
    public static function addresses(): array
    {
        return [
            'an IPv4 address' => ['10.0.0.1', '10.0.0.1'],
            'an IPv6 network' => ['2001:db8:1:1:ffff::2', '2001:db8:1:1::'],
            'an IPv4 address written as IPv6' => ['::ffff:10.0.0.1', '::ffff:10.0.0.1'],
            'no address' => [null, ''],
        ];
    }
}
