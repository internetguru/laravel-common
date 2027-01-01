<?php

namespace InternetGuru\LaravelCommon\Support;

use Illuminate\Support\HtmlString;
use InternetGuru\LaravelCommon\View\Components\Icon;

final readonly class Notice
{
    public const HINT = 'hint';

    // The most severe first
    private const TYPES = [
        'danger' => 'fa-solid fa-triangle-exclamation',
        'warning' => 'fa-solid fa-triangle-exclamation',
        'info' => 'fa-solid fa-circle-info',
        'success' => 'fa-solid fa-circle-check',
        self::HINT => 'fa-solid fa-lightbulb',
    ];

    public string $type;

    public string $icon;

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
            self::HINT => __('ig-common::messages.notice.hint'),
            default => __('ig-common::messages.notice.info'),
        };
    }

    // Without the description, as its dates and amounts change while the message stays the same
    public function key(): string
    {
        return hash('crc32b', implode('|', [$this->type, $this->testid, $this->label ?? $this->description]));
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

    /**
     * @param  array<int, self>  $notices
     * @return list<self> hints only when there is nothing else to show
     */
    public static function shown(array $notices): array
    {
        $available = array_filter($notices, fn (self $notice) => ! $notice->hidden);
        $others = array_filter($available, fn (self $notice) => $notice->type !== self::HINT);

        return array_values($others ?: $available);
    }
}
