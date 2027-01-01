<?php

namespace Tests\Unit\Components;

use Tests\TestCase;

class LabelBubbleTest extends TestCase
{
    public function test_the_description_is_in_a_closed_bubble_under_the_label()
    {
        $html = (string) $this->blade('<x-ig::label-bubble text="A & B" color="#b8860b" class="mine" data-testid="status">Wait or <a href="/pay">pay</a>.</x-ig::label-bubble>');

        $this->assertMatchesRegularExpression('/<span class="ig-label-bubble mine" data-testid="status" style="--ig-label-dot: #b8860b"/', $html);
        $this->assertMatchesRegularExpression('/<button type="button" class="ig-label" aria-expanded="false"[^>]*>A &amp; B<\/button>/', $html);
        $this->assertMatchesRegularExpression('/<span class="ig-label-bubble-body" hidden[^>]*>\s*Wait or <a href="\/pay">pay<\/a>\./', $html);
    }

    public function test_the_bubble_may_start_open()
    {
        $html = (string) $this->blade('<x-ig::label-bubble text="Lost" variant="danger" :open="true">Connect again.</x-ig::label-bubble>');

        $this->assertStringContainsString('x-data="labelBubble(true)"', $html);
        $this->assertStringContainsString('aria-expanded="true"', $html);
        $this->assertDoesNotMatchRegularExpression('/ig-label-bubble-body"\s+hidden/', $html);
    }

    public function test_it_takes_the_icon_and_size_of_a_label()
    {
        $html = $this->blade('<x-ig::label-bubble text="Paid" variant="success" icon="fa-solid fa-check" slim>Done.</x-ig::label-bubble>');

        $html->assertSee('class="ig-label ig-label-slim ig-label-icon"', false);
        $html->assertSee('fa-check', false);
    }
}
