<?php

namespace InternetGuru\LaravelCommon\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;
use InternetGuru\LaravelCommon\Support\QrCode;
use InternetGuru\LaravelCommon\Support\ShareMenu;

class SharePage extends Component
{
    public string $url;

    public string $svg;

    public string $id;

    public bool $page;

    public string $linkText;

    /**
     * @param  string|null  $shareTitle  Title handed to the device's share menu; the page's own by default, none for another URL
     * @param  bool  $link  Render the link; without it, only the modal for share buttons elsewhere
     * @param  bool|null  $page  Whether the current page is shared, with its own items and order; by default when no URL is given
     */
    public function __construct(
        ?string $url = null,
        public ?string $title = null,
        public string $icon = 'fa-solid fa-fw fa-share-nodes',
        int $size = 200,
        ?string $id = null,
        public ?string $shareTitle = null,
        public bool $link = true,
        ?bool $page = null,
    ) {
        $this->url = $url ?? url()->full();
        $this->page = $page ?? $url === null;
        $itemTitle = $this->page && $title === null ? app(ShareMenu::class)->title() : null;
        $this->title = $title ?? $itemTitle ?? __('ig-common::layouts.share.title');
        $this->linkText = $itemTitle ?? __('ig-common::layouts.share.link');
        $this->shareTitle = $shareTitle ?? ($this->page ? null : '');
        $this->svg = QrCode::svg($this->url, $size);
        $this->id = $id ?? ($title === null ? self::defaultId() : Modal::idFor($title));
    }

    /** Id of the modal a share button opens unless told otherwise. */
    public static function defaultId(): string
    {
        return Modal::idFor(__('ig-common::layouts.share.title'));
    }

    public function render(): View
    {
        return view('ig-common::components.share-page', [
            'items' => app(ShareMenu::class)->items([
                'url' => $this->url,
                'svg' => $this->svg,
                'shareTitle' => $this->shareTitle,
            ], $this->page),
            'isBuiltIn' => fn (string $name): bool => isset(ShareMenu::BUILT_IN[$name]),
        ]);
    }
}
