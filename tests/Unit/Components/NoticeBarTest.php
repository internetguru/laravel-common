<?php

namespace Tests\Unit\Components;

use Illuminate\Support\Facades\Config;
use InternetGuru\LaravelCommon\Support\Notice;
use Tests\TestCase;

class NoticeBarTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Config::set(['app.demo' => false, 'app.readonly' => false, 'app.env' => 'production', 'mail.default' => 'array']);
    }

    /**
     * @param  list<Notice>  $notices
     */
    private function bar(array $notices): string
    {
        return (string) $this->blade('<x-ig::notice-bar :notices="$notices" />', ['notices' => $notices]);
    }

    private function openNotice(string $html): string
    {
        $this->assertSame(1, substr_count($html, 'ig-notice-open'));
        preg_match('/ig-notice-open[^>]*data-testid="([^"]+)"/', $html, $match);

        return $match[1];
    }

    public function test_nothing_shows_without_a_notice()
    {
        $this->assertStringNotContainsString('alert', $this->bar([]));
    }

    public function test_notices_are_sorted_by_severity_and_the_most_severe_is_open()
    {
        Config::set('app.readonly', true);

        $html = $this->bar([
            new Notice('success', 'Saved', testid: 'success'),
            new Notice('info', 'First', testid: 'first'),
            new Notice('unknown', 'Second', testid: 'second'),
            new Notice('danger', 'Broken', testid: 'danger'),
        ]);

        preg_match_all('/<li[^>]*data-testid="([^"]+)"/', $html, $order);
        $this->assertSame(['danger', 'readonly-mode-info', 'first', 'second', 'success'], $order[1]);
        $this->assertSame('danger', $this->openNotice($html));
        $this->assertStringContainsString('alert alert-danger', $html);
    }

    public function test_of_one_type_notices_go_before_the_modes_and_hints_after_them()
    {
        Config::set('app.demo', true);

        $html = (string) $this->blade('<x-ig::notice-bar :notices="$notices" :hints="$hints" />', [
            'notices' => [new Notice('info', 'Activate', testid: 'message')],
            'hints' => [new Notice('info', 'Install', testid: 'hint')],
        ]);

        preg_match_all('/<li[^>]*data-testid="(message|demo-mode-info|hint)"/', $html, $order);
        $this->assertSame(['message', 'demo-mode-info', 'hint'], $order[1]);
    }

    public function test_a_notice_without_a_label_is_named_by_its_type_only_on_its_chip()
    {
        $html = $this->bar([new Notice('warning', 'Plan <b>overdue</b>')]);

        $this->assertStringContainsString('Warning</button>', $html);
        $this->assertStringNotContainsString('<strong>', $html);
        $this->assertStringContainsString('Plan <b>overdue</b>', $html);
    }

    public function test_a_hidden_notice_is_not_open_and_alone_hides_the_bar()
    {
        $hidden = new Notice('danger', 'Later', testid: 'hidden', hidden: true);

        $this->assertStringContainsString('rounded-0 d-none', $this->bar([$hidden]));

        $html = $this->bar([$hidden, new Notice('info', 'Now', testid: 'shown')]);
        $this->assertSame('shown', $this->openNotice($html));
        $this->assertStringNotContainsString('rounded-0 d-none', $html);
    }
}
