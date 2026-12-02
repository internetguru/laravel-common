<?php

namespace InternetGuru\LaravelCommon\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Registers the surrounding Livewire component, which uses WatchesForChanges,
 * with the shared watch clock.
 */
class Watch extends Component
{
    /** @var list<string> Public methods Blade would otherwise hand to the view, shadowing its data */
    protected $except = ['messages'];

    /** @param  string|false|null  $message  Its own text for both toasts, or false for no toast after an update */
    public function __construct(
        public int $interval = 15,
        public string|bool|null $message = null,
    ) {}

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'offline' => __('ig-common::watch.offline'),
            'online' => __('ig-common::watch.online'),
            'stale' => __('ig-common::watch.stale'),
            'updated' => __('ig-common::watch.updated'),
            'reload' => __('ig-common::watch.reload'),
        ];
    }

    public function render(): View
    {
        $ownText = is_string($this->message) ? $this->message : null;

        return view('ig-common::components.watch', [
            'messages' => self::messages(),
            'updated' => $this->message === false ? null : ($ownText ?? __('ig-common::watch.updated')),
            'stale' => $ownText,
        ]);
    }
}
