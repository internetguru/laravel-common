<?php

namespace InternetGuru\LaravelCommon\View\Components;

use Illuminate\Support\HtmlString;
use Illuminate\View\Component;
use Illuminate\View\View;
use InternetGuru\LaravelCommon\Contracts\ProvidesAppIcons;
use InternetGuru\LaravelCommon\Support\AppManifest;

class AppIcons extends Component
{
    private const FAVICON_ATTRIBUTES = ['href', 'type', 'sizes'];

    public function __construct(
        private ProvidesAppIcons $icons,
        private AppManifest $manifest,
    ) {}

    public function render(): View
    {
        return view('ig-common::components.app-icons', [
            'favicons' => array_map($this->faviconAttributes(...), $this->icons->favicons()),
            'appleTouchIcon' => $this->icons->appleTouchIcon(),
            'manifestUrl' => $this->manifest->url(),
            'themeColor' => config('ig-common.app_icons.theme_color'),
            'appName' => $this->manifest->name(),
        ]);
    }

    /**
     * @param  array{href: string, type?: string, sizes?: string}  $icon
     */
    private function faviconAttributes(array $icon): HtmlString
    {
        $attributes = '';
        foreach (self::FAVICON_ATTRIBUTES as $name) {
            if (isset($icon[$name]) && $icon[$name] !== '') {
                $attributes .= ' ' . $name . '="' . e($icon[$name]) . '"';
            }
        }

        return new HtmlString($attributes);
    }
}
