<?php

namespace Tests\Unit\Components;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Cookie;
use InternetGuru\LaravelCommon\Support\Notice;
use Tests\TestCase;

class NoticeBarTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Config::set(['app.demo' => false, 'app.readonly' => false, 'app.env' => 'production', 'mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.example.com']);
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

    public function test_of_one_type_notices_go_before_the_modes()
    {
        Config::set('app.demo', true);

        preg_match_all('/<li[^>]*data-testid="(message|demo-mode-info)"/', $this->bar([new Notice('info', 'Activate', testid: 'message')]), $order);
        $this->assertSame(['message', 'demo-mode-info'], $order[1]);
    }

    public function test_hints_show_only_without_another_message()
    {
        $hint = new Notice('hint', 'Install', testid: 'hint');
        $isShown = fn (string $html) => ! preg_match('/<li[^>]*data-testid="hint"[^>]* hidden/', $html);

        $this->assertTrue($isShown($this->bar([$hint])));
        $this->assertTrue($isShown($this->bar([$hint, new Notice('info', 'Later', hidden: true)])));
        $this->assertFalse($isShown($this->bar([$hint, new Notice('success', 'Saved', testid: 'success')])));
    }

    public function test_the_remembered_state_holds_until_the_messages_change()
    {
        $notices = fn (string $days) => [new Notice('danger', "Ends in $days days", 'Plan', testid: 'plan'), new Notice('info', 'Install', testid: 'app')];
        preg_match('/data-set="(\w+)"/', $this->bar($notices('3')), $set);

        request()->cookies->set('ig_notices', "$set[1]." . $notices('3')[1]->key());
        $this->assertSame('app', $this->openNotice($this->bar($notices('2'))));
        $this->assertSame("$set[1]." . $notices('3')[1]->key(), Cookie::queued('ig_notices')->getValue());

        request()->cookies->set('ig_notices', "$set[1].");
        $this->assertStringNotContainsString('ig-notice-open', $this->bar($notices('2')));

        $this->assertSame('overdue', $this->openNotice($this->bar([new Notice('danger', 'Pay', testid: 'overdue'), ...$notices('2')])));
    }

    public function test_an_invalid_cookie_is_ignored()
    {
        request()->cookies->set('ig_notices', '"><script>');

        $html = $this->bar([new Notice('info', 'Install', testid: 'app')]);
        $this->assertSame('app', $this->openNotice($html));
        $this->assertStringNotContainsString('data-remembered', $html);
    }

    public function test_a_notice_without_a_label_is_named_by_its_type()
    {
        $html = $this->bar([new Notice('warning', 'Plan <b>overdue</b>')]);

        $this->assertStringContainsString('Warning</span>', $html);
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
