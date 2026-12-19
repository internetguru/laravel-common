<?php

namespace InternetGuru\LaravelCommon\Support;

use Illuminate\Support\Facades\Lang;
use InternetGuru\LaravelCommon\Contracts\ProvidesAppIcons;

/**
 * The web app manifest and the app name, in the language of the current request.
 */
class AppManifest
{
    public function __construct(private ProvidesAppIcons $icons) {}

    public function name(): string
    {
        return $this->translate(config('ig-common.app_icons.name_key')) ?? (string) config('app.name');
    }

    public function url(): ?string
    {
        $path = config('ig-common.app_icons.manifest_path');

        // Root-relative like the icons, so a proxy without trusted headers cannot make it http on an https page
        return is_string($path) && trim($path, '/') !== '' ? '/' . ltrim($path, '/') : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $config = config('ig-common.app_icons');

        return array_filter([
            'id' => '/',
            'name' => $this->name(),
            'short_name' => $this->translate($config['short_name_key'] ?? null) ?? $this->name(),
            'description' => $this->translate($config['description_key'] ?? null),
            'lang' => app()->getLocale(),
            'start_url' => '/',
            'scope' => '/',
            'display' => $config['display'] ?? null,
            'orientation' => $config['orientation'] ?? null,
            'theme_color' => $config['theme_color'] ?? null,
            'background_color' => $config['background_color'] ?? null,
            'icons' => $this->icons->manifestIcons(),
        ], fn ($value) => $value !== null && $value !== '');
    }

    private function translate(mixed $key): ?string
    {
        if (! is_string($key) || $key === '' || ! Lang::has($key)) {
            return null;
        }
        $text = __($key);

        return is_string($text) ? $text : null;
    }
}
