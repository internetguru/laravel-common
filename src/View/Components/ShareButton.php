<?php

namespace InternetGuru\LaravelCommon\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Opens the share modal rendered elsewhere on the page by `x-ig::share-page`, such as in the footer.
 */
class ShareButton extends Component
{
    public string $for;

    public string $buttonClass;

    public function __construct(
        ?string $for = null,
        public string $icon = 'fa-solid fa-fw fa-share-nodes',
        public bool $iconOnly = false,
        ?string $buttonClass = null,
    ) {
        $this->for = $for ?? SharePage::defaultId();
        $this->buttonClass = $buttonClass ?? ($iconOnly ? 'btn btn-outline-primary' : 'btn btn-ico btn-outline-primary');
    }

    public function render(): View
    {
        return view('ig-common::components.share-button');
    }
}
