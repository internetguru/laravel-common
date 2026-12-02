<?php

namespace Tests\Unit\Components;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class WatchTest extends TestCase
{
    public function test_it_offers_the_default_texts_of_both_toasts()
    {
        $options = $this->watchOptions('<x-ig::watch />');

        $this->assertSame(__('ig-common::watch.updated'), $options['updated']);
        $this->assertNull($options['stale']);
        $this->assertSame(__('ig-common::watch.stale'), $options['messages']['stale']);
    }

    public function test_its_own_message_is_the_text_of_both_toasts()
    {
        $options = $this->watchOptions('<x-ig::watch message="Order changed" />');

        $this->assertSame(['Order changed', 'Order changed'], [$options['updated'], $options['stale']]);
    }

    public function test_a_component_that_announces_changes_itself_gets_no_toast_after_an_update()
    {
        $options = $this->watchOptions('<x-ig::watch :message="false" />');

        $this->assertNull($options['updated']);
        $this->assertNull($options['stale']);
    }

    /** @return array<string, mixed> */
    private function watchOptions(string $blade): array
    {
        preg_match("/JSON\\.parse\\('(.*)'\\)/", Blade::render($blade), $match);

        return json_decode(json_decode('"' . $match[1] . '"'), true);
    }
}
