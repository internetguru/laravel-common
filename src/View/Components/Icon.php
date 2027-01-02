<?php

namespace InternetGuru\LaravelCommon\View\Components;

use BladeUI\Icons\Exceptions\SvgNotFound;
use BladeUI\Icons\Factory;
use Illuminate\Support\HtmlString;
use Illuminate\View\Component;
use Illuminate\View\View;
use InvalidArgumentException;

class Icon extends Component
{
    private const SETS = [
        'fa' => 'fas',
        'fas' => 'fas',
        'fa-solid' => 'fas',
        'far' => 'far',
        'fa-regular' => 'far',
        'fab' => 'fab',
        'fa-brands' => 'fab',
    ];

    private const MODIFIER = '/^fa-(fw|width-auto|width-fixed|2xs|xs|sm|lg|xl|2xl|[1-9]x|10x|spin|spin-pulse|spin-reverse|pulse|beat|beat-fade|bounce|fade|shake|flip|flip-horizontal|flip-vertical|flip-both|flip-360|buzz|float|jello|swing|wag|spin-snap|spin-snap-4|spin-snap-8|canvas-square|canvas-roomy|sr-only|rotate-(90|180|270|by)|border|inverse|pull-(left|right|start|end)|li|stack-1x|stack-2x|swap-opacity)$/';

    public function __construct(public string $name) {}

    public function render(): View
    {
        return view('ig-common::components.icon');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function html(string $name, array $attributes = []): HtmlString
    {
        if (trim($name) === '') {
            return new HtmlString('');
        }

        try {
            [$set, $icon, $classes] = self::parse($name);
            $classes = ['svg-inline--fa', ...$classes, ...self::tokens((string) ($attributes['class'] ?? ''))];
            unset($attributes['class']);

            $defaults = isset($attributes['aria-label']) || isset($attributes['title'])
                ? ['role' => 'img', 'height' => '1em']
                : ['aria-hidden' => 'true', 'focusable' => 'false', 'height' => '1em'];

            $attributes = self::escape(['class' => implode(' ', $classes), ...$defaults, ...$attributes]);
            $title = $attributes['title'] ?? null;
            unset($attributes['title']);
            $svg = app(Factory::class)->svg("{$set}-{$icon}", '', $attributes)->toHtml();

            if (is_string($title)) {
                $svg = preg_replace_callback('/<svg[^>]*>/', fn (array $tag) => $tag[0] . "<title>{$title}</title>", $svg, 1) ?? $svg;
            }

            return new HtmlString($svg);
        } catch (SvgNotFound|InvalidArgumentException $e) {
            if (! app()->isProduction()) {
                throw $e;
            }
            report($e);

            return new HtmlString('');
        }
    }

    /** Whether the classes name an icon, for a value that comes from a person or the database; reports nothing. */
    public static function exists(string $name): bool
    {
        try {
            [$set, $icon] = self::parse($name);
            app(Factory::class)->svg("{$set}-{$icon}");

            return true;
        } catch (SvgNotFound|InvalidArgumentException) {
            return false;
        }
    }

    /**
     * @return array{string, string, list<string>}
     */
    private static function parse(string $name): array
    {
        $set = 'fas';
        $icon = null;
        $classes = [];
        foreach (self::tokens($name) as $token) {
            if (isset(self::SETS[$token])) {
                $set = self::SETS[$token];

                continue;
            }
            if (str_starts_with($token, 'fa-') && ! preg_match(self::MODIFIER, $token)) {
                if ($icon !== null) {
                    throw new InvalidArgumentException("More than one Font Awesome icon in \"{$name}\".");
                }
                $icon = substr($token, 3);
            }
            $classes[] = $token;
        }
        if ($icon === null) {
            throw new InvalidArgumentException("No Font Awesome icon in \"{$name}\".");
        }

        return [$set, $icon, $classes];
    }

    /**
     * @return list<string>
     */
    private static function tokens(string $classes): array
    {
        return preg_split('/\s+/', trim($classes), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /**
     * Blade Icons prints attribute values as they are and a list item as a bare attribute name; Blade may have escaped a value already.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<int|string, string>
     */
    private static function escape(array $attributes): array
    {
        $escaped = [];
        foreach ($attributes as $name => $value) {
            if ($value === true) {
                $escaped[] = e($name);
            } elseif ($value !== false && $value !== null) {
                $escaped[e($name)] = e((string) $value, false);
            }
        }

        return $escaped;
    }
}
