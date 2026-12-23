<?php

namespace InternetGuru\LaravelCommon\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Prints nothing where it stands: its content is shown in the page's share modal, rendered later.
 */
class ShareItem extends Component
{
    public function __construct(public string $name, public ?string $title = null) {}

    public function render(): View
    {
        return view('ig-common::components.share-item');
    }
}
