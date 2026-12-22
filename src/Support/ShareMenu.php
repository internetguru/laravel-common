<?php

namespace InternetGuru\LaravelCommon\Support;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\View;
use Illuminate\Support\HtmlString;

/**
 * The named items of the share modal and their order.
 *
 * Global items and their order are kept for the life of the process, those of
 * a page for one request only: the container binds this class as scoped.
 */
class ShareMenu
{
    public const BUILT_IN = [
        'qr' => 'ig-common::components.partials.share.qr',
        'copy' => 'ig-common::components.partials.share.copy',
        'native' => 'ig-common::components.partials.share.native',
        'url' => 'ig-common::components.partials.share.url',
    ];

    /** @var array<string, view-string> */
    protected static array $views = self::BUILT_IN;

    /** @var array<int, string>|null */
    protected static ?array $order = null;

    /** @var array<string, Htmlable> */
    protected array $pageItems = [];

    /** @var array<int, string>|null */
    protected ?array $pageOrder = null;

    /**
     * Add an item to every share modal, or replace the one of the same name.
     *
     * @param  view-string  $view
     */
    public static function register(string $name, string $view): void
    {
        static::$views[$name] = $view;
    }

    /**
     * The items to show and their order; an item left out is hidden.
     *
     * @param  array<int, string>  $names
     */
    public static function order(array $names): void
    {
        static::$order = $names;
    }

    /** Forget every global item and order, for tests. */
    public static function flush(): void
    {
        static::$views = self::BUILT_IN;
        static::$order = null;
    }

    public function addToPage(string $name, Htmlable $content): void
    {
        $this->pageItems[$name] = $content;
    }

    /** @param  array<int, string>  $names */
    public function orderPage(array $names): void
    {
        $this->pageOrder = $names;
    }

    /**
     * @param  array<string, mixed>  $data  What the items' views are given
     * @param  bool  $page  Include the items and the order of the current page
     * @return array<string, Htmlable>
     */
    public function items(array $data, bool $page = true): array
    {
        $pageItems = $page ? $this->pageItems : [];
        $items = [];

        foreach ($this->names($pageItems, $page ? $this->pageOrder : null) as $name) {
            $item = $pageItems[$name] ?? null;

            if ($item === null && isset(static::$views[$name])) {
                $item = new HtmlString(View::make(static::$views[$name], $data)->render());
            }
            if ($item !== null) {
                $items[$name] = $item;
            }
        }

        return $items;
    }

    /**
     * @param  array<string, Htmlable>  $pageItems
     * @param  array<int, string>|null  $pageOrder
     * @return array<int, string>
     */
    protected function names(array $pageItems, ?array $pageOrder): array
    {
        return $pageOrder ?? [
            ...(static::$order ?? array_keys(static::$views)),
            ...array_keys($pageItems),
        ];
    }
}
