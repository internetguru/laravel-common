<?php

namespace InternetGuru\LaravelCommon\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\View\Component;
use InternetGuru\LaravelCommon\Support\ModeNotices;
use InternetGuru\LaravelCommon\Support\Notice;

class NoticeBar extends Component
{
    /**
     * @param  array<int, Notice>  $notices
     * @param  array<int, Notice>  $hints
     */
    public function __construct(private array $notices = [], private array $hints = []) {}

    public function render(): View
    {
        $modes = $this->modes();
        // Of one type, the application's own notices go before the modes, and hints after them
        $notices = Notice::sort([...$this->notices, ...$modes, ...$this->hints]);
        $open = array_find($notices, fn (Notice $notice) => ! $notice->hidden);

        return view('ig-common::components.notice-bar', [
            'sortedNotices' => $notices,
            'open' => $open,
            'variant' => ($open ?? $notices[0] ?? null)?->type,
            'testid' => $modes ? 'demo-info' : 'notice-bar',
        ]);
    }

    /**
     * @return list<Notice> only once a page, which may place both the demo and the read-only notice
     */
    private function modes(): array
    {
        if (ViewFactory::hasRenderedOnce('ig-mode-info')) {
            return [];
        }
        ViewFactory::markAsRenderedOnce('ig-mode-info');

        return ModeNotices::all();
    }
}
