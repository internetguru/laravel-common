<?php

namespace InternetGuru\LaravelCommon\View\Components;

use Illuminate\View\View;
use UnitEnum;

/**
 * A label that opens its description, given as the slot, in a bubble on a click.
 */
class LabelBubble extends Label
{
    /**
     * @param  bool  $open  Show the description from the start, for a state somebody has to act on.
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
    ) {
        parent::__construct($text, $variant, $color, $group, $key, $icon, $slim);
    }

    public function render(): View
    {
        return view('ig-common::components.label-bubble');
    }
}
