<?php

namespace InternetGuru\LaravelCommon\View\Components;

use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Cookie as HttpCookie;
use UnitEnum;

/**
 * A label that opens its description, given as the slot, in a bubble on a click.
 */
class LabelBubble extends Label
{
    // Holds the hashed keys of the bubbles closed for good, joined by dots
    public const COOKIE = 'ig_bubbles';

    public ?string $rememberKey;

    /**
     * @param  bool  $open  Show the description from the start, for a state somebody has to act on.
     * @param  string|null  $remember  A key of what the description explains. The bubble starts open until it is closed once, on any page with the same key.
     */
    public function __construct(
        ?string $text = null,
        ?string $variant = null,
        ?string $color = null,
        ?string $group = null,
        string|int|UnitEnum|null $key = null,
        ?string $icon = null,
        bool $slim = false,
        public bool $open = false,
        ?string $remember = null,
    ) {
        parent::__construct($text, $variant, $color, $group, $key, $icon, $slim);
        $this->rememberKey = filled($remember) ? hash('crc32b', $remember) : null;
        $this->open = $this->rememberKey === null ? $open : ! $this->isRememberedClosed($this->rememberKey);
    }

    private function isRememberedClosed(string $key): bool
    {
        $cookie = request()->cookie(self::COOKIE);

        if (! is_string($cookie) || ! preg_match('/^[0-9a-f]{8}(\.[0-9a-f]{8})*$/D', $cookie) || ! in_array($key, explode('.', $cookie), true)) {
            return false;
        }
        $this->renewCookie($cookie);

        return true;
    }

    // Safari drops a cookie written by a script after a week, but not one the server sent
    private function renewCookie(string $value): void
    {
        Cookie::queue(HttpCookie::create(self::COOKIE, $value, now()->addYear(), httpOnly: false));
    }

    public function render(): View
    {
        return view('ig-common::components.label-bubble');
    }
}
