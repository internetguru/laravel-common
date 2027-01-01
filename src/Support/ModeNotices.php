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
            config('app.readonly') ? self::notice('warning', 'fa-lock', 'readonly-mode-info', __('ig-common::layouts.readonly_mode.label'), __('ig-common::layouts.readonly_mode')) : null,
            SafeMode::active() ? self::notice('warning', 'fa-shield-halved', 'safe-mode-info', __('ig-common::layouts.safe_mode.label'), __('ig-common::layouts.safe_mode')) : null,
            config('app.demo') ? self::notice('info', 'fa-flask', 'demo-mode-info', __('ig-common::messages.demo.warning.label'), __('ig-common::messages.demo.warning')) : null,
            self::isLocal() ? self::notice('info', 'fa-laptop-code', 'local-mode-info', __('ig-common::messages.mail.local.label'), __('ig-common::messages.mail.local')) : null,
            self::capturesMailOnPurpose() || Helpers::isMailCaptured() ? self::mail() : null,
        ]));
    }

    private static function mail(): Notice
    {
        $isCaptured = Helpers::isMailCaptured();

        return self::notice(
            $isCaptured === self::capturesMailOnPurpose() ? 'info' : 'warning',
            'fa-envelope',
            'mail-mode-info',
            __('ig-common::messages.mail.label'),
            $isCaptured
                ? __('ig-common::messages.mail.captured', ['url' => Helpers::mailpitInboxUrl()])
                : __('ig-common::messages.mail.delivered'),
        );
    }

    private static function notice(string $type, string $icon, string $testid, mixed $label, mixed $markdown): Notice
    {
        return new Notice($type, trim(Str::inlineMarkdown((string) $markdown)), (string) $label, "fa-solid {$icon}", $testid);
    }

    // Demo and localhost must never send real mail, so capturing is the expected state there
    private static function capturesMailOnPurpose(): bool
    {
        return config('app.demo') || self::isLocal();
    }

    private static function isLocal(): bool
    {
        return config('app.env') === 'local';
    }
}
