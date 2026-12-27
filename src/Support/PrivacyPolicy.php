<?php

namespace InternetGuru\LaravelCommon\Support;

use Closure;

/**
 * The sections of the shared privacy policy page and their order.
 *
 * Each package or application registers the section it is responsible for; the
 * page renders them by ascending order, so a lower order sits higher on the
 * page (more specific sections on top, the generic baseline below). Kept for
 * the life of the process, like the share menu.
 */
class PrivacyPolicy
{
    /** @var array<string, array{view: string, order: int, seq: int}> */
    protected static array $sections = [];

    protected static int $nextSeq = 0;

    /** @var (Closure(): ?string)|null */
    protected static ?Closure $emailResolver = null;

    /**
     * Add a section to the privacy page, or replace the one of the same key.
     *
     * @param  string  $view  A Blade view name to include
     * @param  int  $order  Lower sits higher on the page
     */
    public static function register(string $key, string $view, int $order = 100): void
    {
        static::$sections[$key] = ['view' => $view, 'order' => $order, 'seq' => static::$nextSeq++];
    }

    /**
     * The section view names to render, ordered; ties keep registration order.
     *
     * @return array<int, string>
     */
    public static function sections(): array
    {
        $sections = static::$sections;
        uasort($sections, fn ($a, $b) => [$a['order'], $a['seq']] <=> [$b['order'], $b['seq']]);

        return array_values(array_map(fn ($section) => $section['view'], $sections));
    }

    /**
     * Let the application resolve the contact email at request time, e.g. from the
     * account that owns the installation rather than a static config value. Called
     * lazily on each render, so it always reflects the current data.
     *
     * @param  (Closure(): ?string)|null  $resolver
     */
    public static function resolveEmailUsing(?Closure $resolver): void
    {
        static::$emailResolver = $resolver;
    }

    /**
     * The privacy contact email: the application resolver if it returns one, otherwise
     * the `ig-common.privacy.email` config (the deploy-time default). Null when neither
     * yields a value, so the page can treat it as the required value it is.
     */
    public static function email(): ?string
    {
        $value = static::$emailResolver !== null ? (static::$emailResolver)() : null;

        if (! is_string($value) || $value === '') {
            $value = config('ig-common.privacy.email');
        }

        return is_string($value) && $value !== '' ? $value : null;
    }

    /** Forget every section and the email resolver, for tests. */
    public static function flush(): void
    {
        static::$sections = [];
        static::$nextSeq = 0;
        static::$emailResolver = null;
    }
}
