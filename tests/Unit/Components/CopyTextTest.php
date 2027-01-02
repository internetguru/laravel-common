<?php

namespace Tests\Unit\Components;

use Tests\TestCase;

class CopyTextTest extends TestCase
{
    public function test_it_is_a_button_with_the_escaped_text_and_the_error_message()
    {
        $html = $this->blade('<x-ig::copy-text :text="$text" />', ['text' => 'A "1" & B']);

        $html->assertSee('<button', false);
        $html->assertSee('data-copy-text="A &quot;1&quot; &amp; B"', false);
        $html->assertSee('data-copy-error="' . e(__('ig-common::layouts.copy_text.error')) . '"', false);
        $html->assertSeeText(__('ig-common::layouts.copy_text.link'));
    }

    public function test_icon_only_keeps_the_given_text_for_screen_readers()
    {
        $this->blade('<x-ig::copy-text text="123" icon-only title="Copy the code" class="ms-1">Copy the code</x-ig::copy-text>')
            ->assertSee('class="link-ico-only d-print-none ms-1" title="Copy the code"', false)
            ->assertSee('<span class="visually-hidden">Copy the code</span>', false);
    }
}
