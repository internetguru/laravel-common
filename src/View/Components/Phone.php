<?php

namespace InternetGuru\LaravelCommon\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;
use InternetGuru\LaravelCommon\Support\PhoneNumber;

class Phone extends Component
{
    public function __construct(
        public ?string $number = null,
        public string $empty = '—',
    ) {}

    public function href(): string
    {
        return PhoneNumber::href((string) $this->number);
    }

    public function display(): string
    {
        return PhoneNumber::format($this->number);
    }

    public function render(): View
    {
        return view('ig-common::components.phone');
    }
}
