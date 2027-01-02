<?php

namespace Tests\Unit\Support;

use Illuminate\Support\Facades\Cookie;
use InternetGuru\LaravelCommon\Support\BrowserCookie;
use Tests\TestCase;

class BrowserCookieTest extends TestCase
{
    public function test_a_cookie_is_sent_again_with_a_page_but_not_with_a_livewire_update()
    {
        foreach (['X-Livewire', 'X-Livewire-Navigate'] as $header) {
            request()->headers->set($header, '1');
            BrowserCookie::renew('ig_test', 'a.b');
            $this->assertNull(Cookie::queued('ig_test'));
            request()->headers->remove($header);
        }

        BrowserCookie::renew('ig_test', 'a.b');
        $this->assertSame('a.b', Cookie::queued('ig_test')->getValue());
    }
}
