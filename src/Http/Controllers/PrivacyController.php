<?php

namespace InternetGuru\LaravelCommon\Http\Controllers;

use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use InternetGuru\LaravelCommon\Exceptions\ShownHttpException;

class PrivacyController
{
    public function __invoke(): View
    {
        return view('ig-common::layouts.base', [
            'view' => 'privacy.index',
            'title' => __('ig-common::privacy.title'),
            'description' => __('ig-common::privacy.lead'),
            'props' => ['email' => $this->contactEmail()],
        ]);
    }

    /**
     * The contact e-mail interpolated into the default policy text. It is a required
     * variable: missing on debug it fails the page, otherwise it falls back to the
     * application's From address and logs a warning, so a live page is never without one.
     */
    private function contactEmail(): string
    {
        $email = config('ig-common.privacy.email');
        if (is_string($email) && $email !== '') {
            return $email;
        }

        if (config('app.debug')) {
            throw new ShownHttpException(500, __('ig-common::privacy.missing_email'));
        }

        $fallback = (string) config('mail.from.address');
        Log::warning('Privacy page: ig-common.privacy.email is not set; falling back to mail.from.address');

        return $fallback;
    }
}
