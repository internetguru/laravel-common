<?php

namespace InternetGuru\LaravelCommon\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use InternetGuru\LaravelCommon\Contracts\ProvidesAppIcons;

/**
 * The web app manifest and the app name, in the language of the current request.
 */
class AppManifest
{
    public const LOCALE_PATTERN = '[A-Za-z]{2,3}(?:[_-][A-Za-z0-9]{2,8})*';

    public function __construct(private ProvidesAppIcons $icons) {}

    public function name(): string
    {
        return $this->translate(config('ig-common.app_icons.name_key')) ?? (string) config('app.name');
    }

    public function url(): ?string
    {
        $path = config('ig-common.app_icons.manifest_path');

        if (! is_string($path) || trim($path, '/') === '') {
            return null;
        }

        // Root-relative like the icons, so a proxy without trusted headers cannot make it http on an https page
        return '/' . ltrim(str_replace('{locale}', self::linkedLocale(), $path), '/');
    }

    public static function namesLocale(): bool
    {
        $path = config('ig-common.app_icons.manifest_path');

        return is_string($path) && str_contains($path, '{locale}');
    }

    // The page's locale, or one the manifest route serves, so the link never points to a missing manifest
    private static function linkedLocale(): string
    {
        $locale = app()->getLocale();
        if (self::isAvailableLocale($locale)) {
            return $locale;
        }
        $languages = config('languages');
        $fallback = (string) config('app.locale');
        if (self::isAvailableLocale($fallback) || ! is_array($languages) || $languages === []) {
            return $fallback;
        }

        return (string) array_key_first($languages);
    }

    public static function isManifestRequest(Request $request): bool
    {
        $path = config('ig-common.app_icons.manifest_path');
        if (! is_string($path) || ! self::namesLocale()) {
            return false;
        }
        $pattern = str_replace(preg_quote('{locale}', '#'), self::LOCALE_PATTERN, preg_quote(trim($path, '/'), '#'));

        return (bool) preg_match('#^' . $pattern . '$#', $request->path());
    }

    public static function isAvailableLocale(string $locale): bool
    {
        $languages = config('languages');
        $locales = is_array($languages) && $languages !== [] ? array_keys($languages) : [config('app.locale')];

        return in_array($locale, $locales, true);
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
