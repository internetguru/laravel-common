<?php

namespace Tests\Unit\Components;

use Tests\TestCase;

class NativeShareTest extends TestCase
{
    public function test_shares_the_current_page_under_its_own_title_by_default()
    {
        $html = $this->blade('<x-ig::native-share />');

        $html->assertSee('href="' . e(url()->full()) . '"', false);
        $html->assertDontSee('data-share-title', false);
        $html->assertSee(__('ig-common::layouts.native_share.link'));
    }

    public function test_a_given_url_and_title_are_shared()
    {
        $html = $this->blade('<x-ig::native-share url="https://example.com/menu" :title="$title" />', ['title' => 'Lunch "menu"']);

        $html->assertSee('href="https://example.com/menu"', false);
        $html->assertSee('data-share-title="Lunch &quot;menu&quot;"', false);
    }

    public function test_stays_hidden_until_the_browser_is_known_to_support_it()
    {
        $html = $this->blade('<x-ig::native-share />');

        $html->assertSee('x-bind:class="{ \'d-none\': ! supported }"', false);
        $html->assertSee('class="d-none"', false);
    }
}
