<?php

namespace InternetGuru\LaravelCommon\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Cloudflare Turnstile, which tells people from automated browsers. */
class Turnstile
{
    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    // Cloudflare's answers that blame our setup rather than the visitor
    private const SETUP_ERRORS = ['missing-input-secret', 'invalid-input-secret', 'bad-request', 'internal-error'];

    public function siteKey(): string
    {
        return (string) config('ig-common.human_check.site_key');
    }

    public function hasKeys(): bool
    {
        return $this->siteKey() !== '' && $this->secret() !== '';
    }

    /** Null when Cloudflare gave no verdict. */
    public function verify(string $token, string $ip): ?bool
    {
        try {
            $response = Http::asForm()->connectTimeout(3)->timeout(5)->post(self::VERIFY_URL, [
                'secret' => $this->secret(),
                'response' => $token,
                'remoteip' => $ip,
            ]);
        } catch (\Throwable $e) {
            Log::error('The human check cannot reach Cloudflare', ['exception' => $e::class]);

            return null;
        }

        $errors = (array) $response->json('error-codes');
        if (! is_bool($response->json('success')) || array_intersect($errors, self::SETUP_ERRORS) !== []) {
            Log::error('Cloudflare gave the human check no verdict', ['status' => $response->status(), 'errors' => $errors]);

            return null;
        }

        return $response->json('success');
    }

    private function secret(): string
    {
        return (string) config('ig-common.human_check.secret_key');
    }
}
