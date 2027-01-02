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
    // Holds the keys of the messages seen, each with the time it is forgotten: `key-time.key-time`
    public const COOKIE = 'ig_notices';

    /** @param  array<int, Notice>  $notices */
    public function __construct(private array $notices = []) {}

    public function render(): View
    {
        $modes = $this->modes();
        // Of one type, the application's own notices go before the modes
        $notices = Notice::sort([...$this->notices, ...$modes]);
        $shown = Notice::shown($notices);
        $seen = $this->seen();

        return view('ig-common::components.notice-bar', [
            'sortedNotices' => $notices,
            'shown' => $shown,
            'open' => array_find($shown, fn (Notice $notice) => ! in_array($notice->key(), $seen, true)),
            'seen' => $seen,
            'variant' => ($shown[0] ?? $notices[0] ?? null)?->type,
            'testid' => $modes ? 'demo-info' : 'notice-bar',
        ]);
    }

    /**
     * @return list<string>
     */
    private function seen(): array
    {
        $cookie = request()->cookie(self::COOKIE);
        if (! is_string($cookie) || ! preg_match('/^[0-9a-f]{8}-[0-9a-z]{1,8}(\.[0-9a-f]{8}-[0-9a-z]{1,8})*$/D', $cookie)) {
            return [];
        }
        BrowserCookie::renew(self::COOKIE, $cookie);

        $seen = [];
        foreach (explode('.', $cookie) as $entry) {
            [$key, $forgottenAt] = explode('-', $entry);
            if (intval($forgottenAt, 36) > now()->getTimestamp()) {
                $seen[] = $key;
            }
        }

        return $seen;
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
