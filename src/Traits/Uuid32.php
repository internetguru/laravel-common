<?php

namespace InternetGuru\LaravelCommon\Traits;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use InternetGuru\LaravelCommon\Support\Uuid32 as Uuid32Format;

trait Uuid32 // @phpstan-ignore trait.unused (used by the applications)
{
    public function uuid32Column(): string
    {
        return $this->getRouteKeyName();
    }

    public function uuid32RouteName(): string
    {
        return Str::plural(Str::kebab(class_basename($this))) . '.show';
    }

    public function uuid32(): string
    {
        return (string) $this->getAttribute($this->uuid32Column());
    }

    public function uuid32ForHumans(): string
    {
        return Uuid32Format::forHumans($this->uuid32());
    }

    public function shortUuid32ForHumans(): string
    {
        return Uuid32Format::shortForHumans($this->uuid32());
    }

    public function uuid32Url(?string $usp = null, ?string $subdomain = null): string
    {
        $usp = $usp ?? Route::currentRouteName();
        // Positional, so the route may name its parameter as it likes
        $url = route($this->uuid32RouteName(), [$this->uuid32(), 'usp' => $usp]);

        if ($subdomain !== null) {
            $parsed = parse_url($url);
            $parsed['host'] = $subdomain . '.' . $parsed['host'];
            $url = $parsed['scheme'] . '://' . $parsed['host']
                . ($parsed['path'] ?? '')
                . (isset($parsed['query']) ? '?' . $parsed['query'] : '');
        }

        return $url;
    }

    public function uuid32Link(string $content = ''): string
    {
        $url = $this->uuid32Url();
        $title = $this->uuid32ForHumans();
        $content = sprintf($content ?: '%s', '<tt>' . $this->shortUuid32ForHumans() . '</tt>');

        return view('ig-common::components.uuid32-link', compact('url', 'title', 'content'))->render();
    }
}
