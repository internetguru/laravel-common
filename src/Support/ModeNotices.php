<?php

namespace InternetGuru\LaravelCommon\Support;

use Illuminate\Support\Str;

class ModeNotices
{
    /**
     * @return list<Notice> the most restrictive mode first
     */
    public static function all(): array
    {
        return array_values(array_filter([
            config('app.readonly') ? self::notice('warning', 'readonly-mode-info', __('ig-common::layouts.readonly_mode.label'), __('ig-common::layouts.readonly_mode')) : null,
            SafeMode::active() ? self::notice('warning', 'safe-mode-info', __('ig-common::layouts.safe_mode.label'), __('ig-common::layouts.safe_mode')) : null,
            config('app.demo') ? self::notice('info', 'demo-mode-info', __('ig-common::messages.demo.warning.label'), __('ig-common::messages.demo.warning')) : null,
            config('app.env') === 'local' ? self::notice('info', 'local-mode-info', __('ig-common::messages.mail.local.label'), __('ig-common::messages.mail.local')) : null,
            self::mail(),
        ]));
    }

    private static function mail(): ?Notice
    {
        if (EmailRule::isBroken()) {
            return self::notice('danger', 'mail-mode-info', __('ig-common::messages.mail.blocked.label'), __('ig-common::messages.mail.blocked'));
        }
        if (! EmailRule::mustCapture() || EmailRule::delivers()) {
            return null;
        }
        $inbox = Helpers::mailpitInboxUrl();

        return self::notice('info', 'mail-mode-info', __('ig-common::messages.mail.captured.label'), $inbox === null
            ? __('ig-common::messages.mail.captured.no-inbox')
            : __('ig-common::messages.mail.captured', ['url' => $inbox]));
    }

    private static function notice(string $type, string $testid, mixed $label, mixed $markdown): Notice
    {
        return new Notice($type, trim(Str::inlineMarkdown((string) $markdown)), (string) $label, testid: $testid);
    }
}
