<?php

namespace Tests\Unit\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use InternetGuru\LaravelCommon\View\Components\LabelBubble;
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

        $this->assertStringContainsString('aria-expanded="true"', $html);
        $this->assertDoesNotMatchRegularExpression('/ig-label-bubble-body"\s+hidden/', $html);
    }

    public function test_a_remembered_bubble_starts_open_until_closed_on_any_page()
    {
        $template = '<x-ig::label-bubble text="Restricted" remember="restricted">Your own only.</x-ig::label-bubble>';
        $key = hash('crc32b', 'restricted');

        $html = (string) $this->blade($template);
        $this->assertStringContainsString('aria-expanded="true"', $html);
        $this->assertStringContainsString("data-remember=\"$key\"", $html);

        request()->cookies->set('ig_bubbles', hash('crc32b', 'other'));
        $this->assertStringContainsString('aria-expanded="true"', (string) $this->blade($template));

        request()->cookies->set('ig_bubbles', hash('crc32b', 'other') . ".$key");
        $html = (string) $this->blade($template);
        $this->assertStringContainsString('aria-expanded="false"', $html);
        $this->assertMatchesRegularExpression('/ig-label-bubble-body"\s+hidden/', $html);
    }

    public function test_the_cookie_of_the_browser_is_read_and_renewed()
    {
        $this->travelTo(now()->startOfSecond());
        $key = hash('crc32b', 'restricted');
        Route::middleware('web')->get('/bubble', fn () => Blade::render('<x-ig::label-bubble text="Restricted" remember="restricted">Your own only.</x-ig::label-bubble>'));

        $response = $this->withUnencryptedCookie(LabelBubble::COOKIE, $key)->get('/bubble');

        $response->assertSee('aria-expanded="false"', false)->assertPlainCookie(LabelBubble::COOKIE, $key);
        $cookie = $response->getCookie(LabelBubble::COOKIE, false);
        $this->assertSame(now()->addYear()->getTimestamp(), $cookie->getExpiresTime());
        $this->assertFalse($cookie->isHttpOnly());
        $this->assertNull($cookie->getDomain());
    }

    public function test_a_livewire_update_leaves_the_cookie_alone()
    {
        Route::middleware('web')->get('/bubble', fn () => Blade::render('<x-ig::label-bubble text="Restricted" remember="restricted">Your own only.</x-ig::label-bubble>'));

        $this->withUnencryptedCookie(LabelBubble::COOKIE, hash('crc32b', 'restricted'))->withHeader('X-Livewire', '1')->get('/bubble')
            ->assertSee('aria-expanded="false"', false)
            ->assertCookieMissing(LabelBubble::COOKIE);
    }

    public function test_an_invalid_cookie_is_ignored()
    {
        Route::middleware('web')->get('/bubble', fn () => Blade::render('<x-ig::label-bubble text="Restricted" remember="restricted">Your own only.</x-ig::label-bubble>'));

        $this->withUnencryptedCookie(LabelBubble::COOKIE, hash('crc32b', 'restricted') . '."><script>')->get('/bubble')
            ->assertSee('aria-expanded="true"', false)
            ->assertCookieMissing(LabelBubble::COOKIE);
    }

    public function test_an_empty_key_remembers_nothing()
    {
        $html = (string) $this->blade('<x-ig::label-bubble text="Paid" remember="">Done.</x-ig::label-bubble>');

        $this->assertStringContainsString('aria-expanded="false"', $html);
        $this->assertStringNotContainsString('data-remember', $html);
    }

    public function test_it_takes_the_icon_and_size_of_a_label()
    {
        $html = $this->blade('<x-ig::label-bubble text="Paid" variant="success" icon="fa-solid fa-check" slim>Done.</x-ig::label-bubble>');

        $html->assertSee('class="ig-label ig-label-slim ig-label-icon"', false);
        $html->assertSee('fa-check', false);
    }
}
