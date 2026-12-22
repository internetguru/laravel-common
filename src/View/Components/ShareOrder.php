<?php

namespace InternetGuru\LaravelCommon\View\Components;

use Illuminate\View\Component;
use InternetGuru\LaravelCommon\Support\ShareMenu;

/**
 * Sets the items of the page's share modal and their order, and prints nothing.
 */
class ShareOrder extends Component
{
    /** @param  array<int, string>  $items */
    public function __construct(array $items)
    {
        app(ShareMenu::class)->orderPage($items);
    }

    public function render(): string
    {
        return '';
    }
}
