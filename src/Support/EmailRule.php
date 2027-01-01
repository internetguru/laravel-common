<?php

namespace InternetGuru\LaravelCommon\Support;

/** Demo and localhost must capture emails, every other site must send them. */
class EmailRule
{
    // Transports that keep a message instead of sending it
    private const KEEPING_TRANSPORTS = ['log', 'array'];

    public static function isBroken(): bool
    {
        // Automated tests pose as any site and send nothing, so only a test of the rule itself turns it on
        if (app()->runningUnitTests() && ! config('ig-common.email_rule_in_tests')) {
            return false;
        }

        return self::delivers() === self::mustCapture();
    }

    public static function mustCapture(): bool
    {
        return config('app.demo') || config('app.env') === 'local';
    }

    public static function delivers(): bool
    {
        return self::mailerDelivers((string) config('mail.default'));
    }

    /**
     * What to tell a person once an email was to be sent.
     *
     * @return array{type: string, message: string}
     */
    public static function result(string $sent): array
    {
        return self::isBroken()
            ? ['type' => 'warning', 'message' => (string) __('ig-common::messages.mail.not_sent')]
            : ['type' => 'success', 'message' => $sent . Helpers::getEmailClientLink()];
    }

    private static function mailerDelivers(string $mailer): bool
    {
        $config = (array) config("mail.mailers.{$mailer}");
        $transport = $config['transport'] ?? $mailer;

        // These pass a message on to other mailers
        if (in_array($transport, ['failover', 'roundrobin'], true)) {
            return array_any((array) ($config['mailers'] ?? []), fn (string $name) => self::mailerDelivers($name));
        }

        // A URL overrides the host
        $host = parse_url((string) ($config['url'] ?? ''), PHP_URL_HOST) ?: ($config['host'] ?? null);

        return ! in_array($transport, self::KEEPING_TRANSPORTS, true) && $host !== 'mailpit';
    }
}
