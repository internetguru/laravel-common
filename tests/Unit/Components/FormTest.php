<?php

namespace Tests\Unit\Components;

use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use InternetGuru\LaravelRecaptchaV3\RecaptchaV3;
use Tests\TestCase;

class FormTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(RecaptchaV3::class, new class('https://www.google.com/recaptcha', 'sitekey', 'secret', null, 0.7, app(HttpFactory::class), app(Request::class)) extends RecaptchaV3
        {
            public function isEnabled(): bool
            {
                return true;
            }
        });
        Route::post('/pin-login/send', fn () => '')->name('pin-login.form');
    }

    public function test_the_recaptcha_action_is_the_route_and_only_the_field_is_unique()
    {
        $html = Blade::render('<x-ig::form action="/pin-login/send" /><x-ig::form action="/pin-login/send" />');

        $this->assertSame(2, substr_count($html, "{action: 'pin_login_form'}"));
        preg_match_all('/id="g-recaptcha-response-(\w+)"/', $html, $ids);
        $this->assertCount(2, array_unique($ids[1]));
    }

    public function test_a_form_for_an_unnamed_route_still_has_an_action()
    {
        Route::post('/unnamed', fn () => '');

        $this->assertStringContainsString("{action: 'unnamed'}", Blade::render('<x-ig::form action="/unnamed" />'));
    }

    public function test_a_livewire_form_gets_no_recaptcha_field()
    {
        $html = Blade::render('<x-ig::form wire:submit.prevent="send" />');

        $this->assertStringNotContainsString('recaptcha', $html);
    }
}
