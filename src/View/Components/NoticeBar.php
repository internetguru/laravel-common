<?php

namespace InternetGuru\LaravelCommon\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\View\Component;
use InternetGuru\LaravelCommon\Support\BrowserCookie;
use InternetGuru\LaravelCommon\Support\ModeNotices;
use InternetGuru\LaravelCommon\Support\Notice;

class NoticeBar extends Component
{
    // Holds the set of messages it was saved for and the open one, or none when all are folded
    public const COOKIE = 'ig_notices';

    /** @param  array<int, Notice>  $notices */
    public function __construct(private array $notices = []) {}

    public function render(): View
    {
        $modes = $this->modes();
        // Of one type, the application's own notices go before the modes
        $notices = Notice::sort([...$this->notices, ...$modes]);
        $shown = Notice::shown($notices);
        $set = hash('crc32b', implode('|', array_map(fn (Notice $notice) => $notice->key(), $shown)));
        $remembered = $this->remembered($set);

        return view('ig-common::components.notice-bar', [
            'sortedNotices' => $notices,
            'shown' => $shown,
            'open' => $remembered === null
                ? $shown[0] ?? null
                : array_find($shown, fn (Notice $notice) => $notice->key() === $remembered),
            'set' => $set,
            'remembered' => $remembered,
            'variant' => ($shown[0] ?? $notices[0] ?? null)?->type,
            'testid' => $modes ? 'demo-info' : 'notice-bar',
        ]);
    }

    private function remembered(string $set): ?string
    {
        $cookie = request()->cookie(self::COOKIE);
        $isValid = is_string($cookie) && preg_match('/^([0-9a-f]{8})\.([0-9a-f]{8})?$/D', $cookie, $match) && $match[1] === $set;

        if (! $isValid) {
            return null;
        }
        BrowserCookie::renew(self::COOKIE, $cookie);

        return $match[2] ?? '';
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
