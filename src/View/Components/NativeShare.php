<?php

namespace InternetGuru\LaravelCommon\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class NativeShare extends Component
{
    public string $url;

    /**
     * @param  string|null  $title  The shared title: the page's own when null, none when empty
     */
    public function __construct(
        ?string $url = null,
        public ?string $title = null,
        public string $icon = 'fa-solid fa-fw fa-arrow-up-from-bracket',
    ) {
        $this->url = $url ?? url()->full();
    }

    public function render(): View
    {
        return view('ig-common::components.native-share');
    }
}
