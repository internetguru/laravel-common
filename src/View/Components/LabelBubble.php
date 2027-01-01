<?php

namespace InternetGuru\LaravelCommon\View\Components;

use Illuminate\View\View;

/**
 * A label that opens its description, given as the slot, in a bubble on a click.
 */
class LabelBubble extends Label
{
    public function render(): View
    {
        return view('ig-common::components.label-bubble');
    }
}
