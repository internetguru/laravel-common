<?php

namespace Tests\Unit\Livewire;

use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use InternetGuru\LaravelCommon\Livewire\Messages;
use Livewire\Livewire;
use Tests\TestCase;

class MessagesTest extends TestCase
{
    public function test_it_offers_the_connection_texts_in_the_page_language()
    {
        app()->setLocale('cs');

        Livewire::test(Messages::class)
            ->assertSeeHtml('data-ig-offline="' . e(__('ig-common::watch.offline')) . '"')
            ->assertSeeHtml('data-ig-online="' . e(__('ig-common::watch.online')) . '"')
            ->assertSee('Spojení bylo přerušeno.');
    }

    public function test_it_announces_going_offline_on_every_page_only_when_asked()
    {
        Livewire::test(Messages::class)
            ->assertDontSeeHtml('data-ig-offline-everywhere');

        Livewire::test(Messages::class, ['offlineEverywhere' => true])
            ->assertSeeHtml('data-ig-offline-everywhere');
    }

    public function test_it_renders_the_templates_of_the_watcher_toasts()
    {
        Livewire::test(Messages::class)
            ->assertSeeHtml('<template data-ig-toast>')
            ->assertSeeHtml('<template data-ig-toast-success>')
            ->assertSeeHtml('<template data-ig-toast-info>')
            ->assertSeeHtml('data-ig-client-toasts')
            ->assertSeeHtml('ig-toast-warning')
            ->assertSeeHtml('ig-toast-success');
    }

    public function test_it_shows_each_error_from_every_bag_once()
    {
        $errors = (new ViewErrorBag)
            ->put('default', new MessageBag(['email' => ['Default bag error']]))
            ->put('profile', new MessageBag(['name' => ['Named bag error']]));
        session()->flash('errors', $errors);

        Livewire::test(Messages::class)
            ->assertSet('messages', [
                ['type' => 'danger', 'content' => 'Default bag error'],
                ['type' => 'danger', 'content' => 'Named bag error'],
            ]);
    }

    public function test_it_shows_session_success_info_and_warning_messages()
    {
        session()->flash('success', 'Saved');
        session()->flash('info', 'This page was updated.');
        session()->flash('warning', ['First warning', 'Second warning']);

        Livewire::test(Messages::class)
            ->assertSet('messages', [
                ['type' => 'success', 'content' => 'Saved'],
                ['type' => 'info', 'content' => 'This page was updated.'],
                ['type' => 'warning', 'content' => 'First warning'],
                ['type' => 'warning', 'content' => 'Second warning'],
            ]);
    }

    public function test_it_renders_a_link_in_a_warning_as_html()
    {
        session()->flash('warning', 'Signed out. <a href="https://example.com/login">Sign in again</a>.');

        Livewire::test(Messages::class)
            ->assertSeeHtml('Signed out. <a href="https://example.com/login">Sign in again</a>.');
    }

    public function test_it_marks_a_toast_with_its_type_for_the_corner_and_screen_readers()
    {
        session()->flash('success', 'Saved');

        Livewire::test(Messages::class)
            ->assertSeeHtml('ig-toast-success')
            ->assertSeeHtml('<span class="visually-hidden">Success:</span>');
    }
}
