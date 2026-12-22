<?php

namespace Tests\Unit\Components;

use InternetGuru\LaravelCommon\View\Components\SharePage;
use Tests\TestCase;

class ShareButtonTest extends TestCase
{
    public function test_opens_the_modal_of_the_default_share_page()
    {
        $html = $this->blade('<x-ig::share-button /><x-ig::share-page />');

        $html->assertSee("window.igModal.open('" . SharePage::defaultId() . "')", false);
        $html->assertSee('<div id="' . SharePage::defaultId() . '"', false);
    }

    public function test_opens_another_modal()
    {
        $this->blade('<x-ig::share-button for="menu-qr" />')
            ->assertSee("window.igModal.open('menu-qr')", false);
    }

    public function test_an_icon_only_button_keeps_its_name_for_screen_readers()
    {
        $html = $this->blade('<x-ig::share-button icon-only />');

        $html->assertSee('fa-share-nodes', false);
        $html->assertSee('<span class="visually-hidden">' . __('ig-common::layouts.share.link') . '</span>', false);
    }

    public function test_the_modal_can_be_rendered_without_the_link()
    {
        $html = $this->blade('<x-ig::share-page :link="false" />');

        $html->assertDontSee('data-testid="share-page-link"', false);
        $html->assertSee('data-testid="share-page-modal"', false);
    }
}
