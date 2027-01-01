<?php

namespace Tests\Unit\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use InternetGuru\LaravelCommon\Support\EmailRule;
use InternetGuru\LaravelCommon\Support\Helpers;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EmailRuleTest extends TestCase
{
    private function site(string $env, bool $isDemo, string $mailer, ?string $host = null): void
    {
        config([
            'ig-common.email_rule_in_tests' => true,
            'app.env' => $env, 'app.demo' => $isDemo, 'app.debug' => false, 'app.url' => 'https://example.com',
            'mail.default' => $mailer, 'mail.mailers.smtp.host' => $host,
            'mail.mailers.failover' => ['transport' => 'failover', 'mailers' => ['smtp', 'log']],
        ]);
    }

    #[DataProvider('sites')]
    public function test_only_demo_and_localhost_capture_emails(bool $isBroken, string $env, bool $isDemo, string $mailer, ?string $host = null)
    {
        $this->site($env, $isDemo, $mailer, $host);

        $this->assertSame($isBroken, EmailRule::isBroken());
    }

    public static function sites(): array
    {
        return [
            'localhost capturing' => [false, 'local', false, 'smtp', 'mailpit'],
            'localhost logging' => [false, 'local', false, 'log'],
            'localhost sending' => [true, 'local', false, 'smtp', 'smtp.example.com'],
            'demo capturing' => [false, 'production', true, 'smtp', 'mailpit'],
            'demo sending' => [true, 'production', true, 'smtp', 'smtp.example.com'],
            'demo sending through a failover' => [true, 'production', true, 'failover', 'smtp.example.com'],
            'demo capturing through a failover' => [false, 'production', true, 'failover', 'mailpit'],
            'live sending' => [false, 'production', false, 'smtp', 'smtp.example.com'],
            'live capturing' => [true, 'production', false, 'smtp', 'mailpit'],
            'live logging' => [true, 'production', false, 'log'],
        ];
    }

    public function test_a_mailer_url_overrides_the_host()
    {
        $this->site('production', true, 'smtp', 'mailpit');
        $this->assertFalse(EmailRule::isBroken());

        config(['mail.mailers.smtp.url' => 'smtp://user:secret@smtp.example.com:587']);
        $this->assertTrue(EmailRule::isBroken());
    }

    public function test_automated_tests_are_exempt_unless_they_ask_for_the_rule()
    {
        $this->site('production', false, 'log');
        $this->assertTrue(EmailRule::isBroken());

        config(['ig-common.email_rule_in_tests' => false]);
        $this->assertFalse(EmailRule::isBroken());
    }

    public function test_an_illegal_configuration_blocks_and_logs_every_email()
    {
        $this->site('production', false, 'array');
        $log = Log::spy();

        Mail::raw('Secret code', fn ($message) => $message->to('jane@example.com')->subject('Your code'));

        $this->assertCount(0, app('mailer')->getSymfonyTransport()->messages());
        $log->shouldHaveReceived('error')->once()->withArgs(fn (string $message, array $context) => $context['subject'] === 'Your code'
            && ! str_contains(json_encode($context), 'jane@example.com'));
    }

    public function test_a_legal_configuration_lets_emails_through()
    {
        $this->site('local', false, 'array');

        Mail::raw('Hello', fn ($message) => $message->to('jane@example.com'));

        $this->assertCount(1, app('mailer')->getSymfonyTransport()->messages());
    }

    public function test_pages_return_500_only_in_debug_mode()
    {
        Route::middleware('web')->get('/rule', fn () => 'fine');
        $this->site('production', false, 'smtp', 'mailpit');

        $this->get('/rule')->assertOk();

        config(['app.debug' => true]);
        $this->get('/rule')->assertStatus(500)->assertSee('Illegal email configuration')->assertSee('All other sites must send them.');
        $this->getJson('/rule')->assertStatus(500)->assertJsonFragment(['message' => 'Illegal email configuration. Demo and localhost must capture emails. All other sites must send them.']);

        $this->site('production', false, 'smtp', 'smtp.example.com');
        config(['app.debug' => true]);
        $this->get('/rule')->assertOk();
    }

    public function test_the_message_tells_whether_the_email_was_sent()
    {
        $this->site('local', false, 'smtp', 'mailpit');
        $result = EmailRule::result('Code sent.');
        $this->assertSame('success', $result['type']);
        $this->assertStringStartsWith('Code sent. <a href=', $result['message']);

        $this->site('production', false, 'smtp', 'mailpit');
        $this->assertSame(['type' => 'warning', 'message' => 'Email not sent. Emails are blocked on this site.'], EmailRule::result('Code sent.'));
        $this->assertNull(Helpers::mailpitInboxUrl());
    }
}
