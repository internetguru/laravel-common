<?php

namespace InternetGuru\LaravelCommon\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class PrintButton extends Component
{
    public string $text;

    public function __construct(
        public string $selector = '#print-content',
        ?string $text = null,
        public string $icon = 'fa-solid fa-fw fa-print',
        public string $buttonClass = 'btn btn-ico btn-outline-primary',
    ) {
        $this->text = $text ?? __('ig-common::layouts.print');
    }

    public function render(): View
    {
        return view('ig-common::components.print-button');
    }
}
