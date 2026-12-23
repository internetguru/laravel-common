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
        'native' => 'ig-common::components.partials.share.native',
        'url' => 'ig-common::components.partials.share.url',
        'qr' => 'ig-common::components.partials.share.qr',
    ];

    /** Stands in an order for every item the order does not name. */
    public const REST = '...';

    /** Former names of built-in items, still accepted in an order. */
    protected const RENAMED = ['copy' => 'url'];

    /** @var array<string, view-string> */
    protected static array $views = self::BUILT_IN;

    /** @var array<int, string>|null */
    protected static ?array $order = null;

    /** @var array<string, Htmlable> */
    protected array $pageItems = [];

    /** @var array<string, string> */
    protected array $pageTitles = [];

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
     * The items to show and their order; an item left out is hidden, unless `...` stands for the rest.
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

    /** @param  string|null  $title  What the modal is called while it shows the item */
    public function addToPage(string $name, Htmlable $content, ?string $title = null): void
    {
        $this->pageItems[$name] = $content;
        unset($this->pageTitles[$name]);

        if ($title !== null) {
            $this->pageTitles[$name] = $title;
        }
    }

    /** What the first shown item bringing a title calls the modal of the page, if any. */
    public function title(): ?string
    {
        foreach ($this->names(array_keys($this->pageItems), $this->pageOrder) as $name) {
            if (isset($this->pageTitles[$name])) {
                return $this->pageTitles[$name];
            }
        }

        return null;
    }

    /** Whether the page has added an item of the name so far. */
    public function isOnPage(string $name): bool
    {
        return isset($this->pageItems[$name]);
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

        foreach ($this->names(array_keys($pageItems), $page ? $this->pageOrder : null) as $name) {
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
     * @param  array<int, string>  $pageNames
     * @param  array<int, string>|null  $pageOrder
     * @return array<int, string>
     */
    protected function names(array $pageNames, ?array $pageOrder): array
    {
        $all = [...array_keys(static::$views), ...$pageNames];
        $names = [...$this->fillRest(static::$order ?? $all, $all), ...$pageNames];

        return $pageOrder === null ? $names : $this->fillRest($pageOrder, $names);
    }

    /**
     * @param  array<int, string>  $order
     * @param  array<int, string>  $names  What the placeholder stands for, less what the order names itself
     * @return array<int, string>
     */
    protected function fillRest(array $order, array $names): array
    {
        $order = array_values(array_unique(array_map(
            fn (string $name): string => in_array($name, $names, true) ? $name : (self::RENAMED[$name] ?? $name),
            $order,
        )));
        $position = array_search(self::REST, $order, true);
        if ($position !== false) {
            array_splice($order, (int) $position, 1, array_diff($names, $order));
        }

        return $order;
    }
}
