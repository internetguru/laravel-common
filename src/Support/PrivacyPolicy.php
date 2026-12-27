<?php

namespace InternetGuru\LaravelCommon\Support;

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

    /** Forget every section, for tests. */
    public static function flush(): void
    {
        static::$sections = [];
        static::$nextSeq = 0;
    }
}
