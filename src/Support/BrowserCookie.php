<?php

namespace InternetGuru\LaravelCommon\Support;

use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Cookie as HttpCookie;

class BrowserCookie
{
    /**
     * Sends a cookie a script wrote again: Safari drops it after a week, but not one from the server.
     */
    public static function renew(string $name, string $value): void
    {
        // A background update or a prefetch could undo what the person closed meanwhile
        if (request()->hasHeader('X-Livewire') || request()->hasHeader('X-Livewire-Navigate')) {
            return;
        }

        Cookie::queue(HttpCookie::create($name, $value, now()->addYear(), httpOnly: false));
    }
}
