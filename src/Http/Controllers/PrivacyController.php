<?php

namespace InternetGuru\LaravelCommon\Http\Controllers;

use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use InternetGuru\LaravelCommon\Exceptions\ShownHttpException;
use InternetGuru\LaravelCommon\Support\PrivacyPolicy;

class PrivacyController
{
    public function __invoke(): View
    {
        [$email, $emailProvided] = $this->requiredValue(
            PrivacyPolicy::email(),
            'ig-common.privacy.email',
            __('ig-common::privacy.missing_email'),
            __('ig-common::privacy.email_unknown'),
        );

        return view('ig-common::layouts.base', [
            'view' => 'privacy.index',
            'title' => __('ig-common::privacy.title'),
            'description' => __('ig-common::privacy.lead'),
            'props' => ['email' => $email, 'emailProvided' => $emailProvided],
        ]);
    }

    /**
     * Resolve a value the policy text requires. Missing, it fails the page on debug like a
     * missing translation; in production it logs a warning and returns a visible placeholder,
     * so a live page shows an honest "not provided" rather than silently substituting a wrong value.
     *
     * @return array{0: string, 1: bool} the value or its placeholder, and whether it was set
     */
    private function requiredValue(mixed $value, string $key, string $missingMessage, string $placeholder): array
    {
        if (is_string($value) && $value !== '') {
            return [$value, true];
        }

        if (config('app.debug')) {
            throw new ShownHttpException(500, $missingMessage);
        }

        Log::warning("Privacy page: required value {$key} is not set; showing a placeholder");

        return [$placeholder, false];
    }
}
