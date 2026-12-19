<?php

namespace InternetGuru\LaravelCommon\Support;

use InternetGuru\LaravelCommon\Contracts\ProvidesAppIcons;

/**
 * Icons from the files under public/ that ig-common.app_icons.icons names.
 */
class ConfigAppIcons implements ProvidesAppIcons
{
    public function favicons(): array
    {
        $icons = [];
        // The ico declares one size, so browsers that read SVG still prefer the SVG
        if ($href = $this->url('ico')) {
            $icons[] = ['href' => $href, 'sizes' => '32x32'];
        }
        if ($href = $this->url('svg')) {
            $icons[] = ['href' => $href, 'type' => 'image/svg+xml'];
        }
        foreach (['png_32' => '32x32', 'png_16' => '16x16'] as $key => $sizes) {
            if ($href = $this->url($key)) {
                $icons[] = ['href' => $href, 'type' => 'image/png', 'sizes' => $sizes];
            }
        }

        return $icons;
    }

    public function appleTouchIcon(): ?string
    {
        return $this->url('apple_touch');
    }

    public function manifestIcons(): array
    {
        $icons = [];
        foreach (['pwa_192' => '192x192', 'pwa_512' => '512x512'] as $key => $sizes) {
            if ($src = $this->url($key)) {
                $icons[] = ['src' => $src, 'sizes' => $sizes, 'type' => 'image/png'];
            }
        }
        if ($src = $this->url('pwa_maskable')) {
            $icons[] = ['src' => $src, 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'];
        }

        return $icons;
    }

    private function url(string $key): ?string
    {
        $path = config("ig-common.app_icons.icons.{$key}");
        if (! is_string($path) || $path === '' || ! is_file(public_path($path))) {
            return null;
        }

        return asset($path);
    }
}
