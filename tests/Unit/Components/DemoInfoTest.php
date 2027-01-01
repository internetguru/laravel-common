<?php

namespace Tests\Unit\Components;

use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class DemoInfoTest extends TestCase
{
    private function mail(bool $captured): void
    {
        Config::set('mail.default', 'smtp');
        Config::set('mail.mailers.smtp.host', $captured ? 'mailpit' : 'smtp.example.com');
    }

    public function test_nothing_shows_on_a_live_site_that_delivers_mail()
    {
        Config::set('app.demo', false);
        $this->mail(false);

        $this->blade('<x-ig::demo-info />')->assertDontSee('data-testid="demo-info"', false);
    }

    public function test_demo_with_captured_mail_is_an_info_notice_linking_to_the_inbox()
    {
        Config::set('app.demo', true);
        Config::set('app.env', 'local');
        Config::set('app.url', 'http://localhost');
        $this->mail(true);

        $html = $this->blade('<x-ig::demo-info />');
        $html->assertSee('alert-info', false);
        $html->assertDontSee('alert-warning', false);
        $html->assertSee('>captured here</a>', false);
        $html->assertSee('localhost:8025', false);
    }

    public function test_a_demo_that_sends_real_mail_warns()
    {
        Config::set('app.demo', true);
        $this->mail(false);

        $html = $this->blade('<x-ig::demo-info />');
        $html->assertSee('alert-warning', false);
        $html->assertSee('real addresses', false);
        $html->assertDontSee('</a>', false);
    }

    public function test_a_live_site_that_captures_mail_warns_and_links_the_inbox()
    {
        Config::set('app.demo', false);
        Config::set('app.env', 'production');
        Config::set('app.url', 'https://example.com');
        $this->mail(true);

        $html = $this->blade('<x-ig::demo-info />');
        $html->assertSee('alert-warning', false);
        $html->assertSee('>captured here</a>', false);
    }

    public function test_localhost_with_captured_mail_is_an_info_notice()
    {
        Config::set('app.demo', false);
        Config::set('app.env', 'local');
        Config::set('app.url', 'http://localhost');
        $this->mail(true);

        $html = $this->blade('<x-ig::demo-info />');
        $html->assertSee('alert-info', false);
        $html->assertDontSee('alert-warning', false);
        $html->assertSee('data-testid="local-mode-info"', false);
        $html->assertSee('>captured here</a>', false);
        $html->assertSee('localhost:8025', false);
    }

    public function test_localhost_that_delivers_real_mail_warns()
    {
        Config::set('app.demo', false);
        Config::set('app.env', 'local');
        Config::set('app.url', 'http://localhost');
        $this->mail(false);

        $html = $this->blade('<x-ig::demo-info />');
        $html->assertSee('alert-warning', false);
        $html->assertSee('data-testid="local-mode-info"', false);
        $html->assertSee('real addresses', false);
        $html->assertDontSee('</a>', false);
    }

    public function test_read_only_and_safe_mode_share_one_bar_with_the_most_restrictive_first()
    {
        Config::set(['app.demo' => false, 'app.env' => 'production', 'app.readonly' => true, 'ig-common.safe.enabled' => true]);
        $this->mail(false);

        $html = $this->blade('<x-ig::mode-info />');
        $html->assertSeeInOrder(['alert-warning', 'readonly-mode-info', 'safe-mode-info'], false);
        $html->assertDontSee('demo-mode-info', false);
        $html->assertDontSee('mail-mode-info', false);
    }

    public function test_safe_mode_makes_the_notice_of_a_demo_a_warning()
    {
        Config::set(['app.demo' => true, 'ig-common.safe.enabled' => true]);
        $this->mail(true);

        $this->blade('<x-ig::mode-info />')->assertSee('alert-warning', false)->assertSee('demo-mode-info', false);
    }

    public function test_a_page_placing_both_former_notices_gets_one_bar()
    {
        Config::set(['app.demo' => true, 'app.readonly' => true]);
        $this->mail(true);

        $html = (string) $this->blade('<x-ig::demo-info /><x-ig::read-only-mode-info />');
        $this->assertSame(1, substr_count($html, 'data-testid="demo-info"'));
        $this->assertSame(1, substr_count($html, 'data-testid="readonly-mode-info"'));
    }
}
