<?php

namespace InternetGuru\LaravelCommon\Support;

use Illuminate\Support\HtmlString;
use InternetGuru\LaravelCommon\View\Components\Icon;

final readonly class Notice
{
    // The most severe first
    private const TYPES = [
        'danger' => 'fa-solid fa-triangle-exclamation',
        'warning' => 'fa-solid fa-triangle-exclamation',
        'info' => 'fa-solid fa-circle-info',
        'success' => 'fa-solid fa-circle-check',
    ];

    public string $type;

    public string $icon;

    /** @param  string  $description  HTML, read after the label */
    public function __construct(
        string $type,
        public string $description,
        public ?string $label = null,
        ?string $icon = null,
        public ?string $testid = null,
        public string $class = '',
        public bool $hidden = false,
    ) {
        $this->type = isset(self::TYPES[$type]) ? $type : 'info';
        $this->icon = $icon ?? self::TYPES[$this->type];
    }

    public function iconHtml(): HtmlString
    {
        return Icon::html($this->icon);
    }

    public function chipLabel(): string
    {
        return $this->label ?? (string) match ($this->type) {
            'danger' => __('ig-common::messages.notice.danger'),
            'warning' => __('ig-common::messages.notice.warning'),
            'success' => __('ig-common::messages.notice.success'),
            default => __('ig-common::messages.notice.info'),
        };
    }

    /**
     * @param  array<int, self>  $notices
     * @return list<self>
     */
    public static function sort(array $notices): array
    {
        $severity = array_flip(array_keys(self::TYPES));
        usort($notices, fn (self $a, self $b) => $severity[$a->type] <=> $severity[$b->type]);

        return $notices;
    }
}
