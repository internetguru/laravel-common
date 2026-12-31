<?php

namespace InternetGuru\LaravelCommon\View\Components;

use Illuminate\View\Component;
use InternetGuru\LaravelCommon\Support\Helpers;
use InternetGuru\LaravelCommon\Support\SafeMode;

class ModeInfo extends Component
{
    public function render()
    {
        return view('ig-common::components.mode-info', [
            'notices' => $this->notices(),
            'variant' => $this->variant(),
        ]);
    }

    /**
     * @return array<string, string> the test id of each sentence and its Markdown, the most restrictive mode first
     */
    private function notices(): array
    {
        $isMailShown = $this->capturesMailOnPurpose() || Helpers::isMailCaptured();

        return array_filter([
            'readonly-mode-info' => config('app.readonly') ? (string) __('ig-common::layouts.readonly_mode') : null,
            'safe-mode-info' => SafeMode::active() ? (string) __('ig-common::layouts.safe_mode') : null,
            'demo-mode-info' => config('app.demo') ? (string) __('ig-common::messages.demo.warning') : null,
            'local-mode-info' => $this->isLocal() ? (string) __('ig-common::messages.mail.local') : null,
            'mail-mode-info' => $isMailShown ? $this->mailNotice() : null,
        ]);
    }

    private function mailNotice(): string
    {
        return Helpers::isMailCaptured()
            ? (string) __('ig-common::messages.mail.captured', ['url' => Helpers::mailpitInboxUrl()])
            : (string) __('ig-common::messages.mail.delivered');
    }

    private function variant(): string
    {
        $isRestricted = config('app.readonly') || SafeMode::active();

        return ! $isRestricted && $this->capturesMailOnPurpose() && Helpers::isMailCaptured() ? 'info' : 'warning';
    }

    // Demo and localhost must never send real mail, so capturing is the expected state there
    private function capturesMailOnPurpose(): bool
    {
        return config('app.demo') || $this->isLocal();
    }

    private function isLocal(): bool
    {
        return config('app.env') === 'local';
    }
}
