<?php

namespace InternetGuru\LaravelCommon\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Copies a plain value, such as a code or an account number; `x-ig::copy-url` is for an address.
 */
class CopyText extends Component
{
    public function __construct(
        public string $text,
        public string $icon = 'fa-regular fa-fw fa-copy',
        public string $copiedIcon = 'fa-solid fa-fw fa-check',
        public bool $iconOnly = false,
    ) {}

    public function render(): View
    {
        return view('ig-common::components.copy-text');
    }
}
