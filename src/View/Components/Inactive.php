<?php

namespace InternetGuru\LaravelCommon\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

// An unavailable action stays where it is, grayed out, and says why
class Inactive extends Component
{
    public function __construct(public string $hint) {}

    public function render(): View
    {
        return view('ig-common::components.inactive');
    }
}
