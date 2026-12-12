<?php

namespace Tests\Unit\Components;

use Illuminate\Auth\GenericUser;
use Tests\TestCase;

class AdminButtonTextTest extends TestCase
{
    public function test_a_guest_sees_the_slot()
    {
        $this->blade('<x-ig::admin-button-text>Send</x-ig::admin-button-text>')->assertSee('Send');
    }

    public function test_a_user_model_without_roles_sees_the_slot()
    {
        $this->actingAs(new GenericUser(['id' => 1]));

        $this->blade('<x-ig::admin-button-text>Send</x-ig::admin-button-text>')->assertSee('Send');
    }

    public function test_an_admin_sees_the_admin_text()
    {
        $this->actingAs(new class(['id' => 1]) extends GenericUser
        {
            public function isAdmin(): bool
            {
                return true;
            }
        });

        $this->blade('<x-ig::admin-button-text>Send</x-ig::admin-button-text>')
            ->assertSee(__('ig-common::layouts.submit-admin'))
            ->assertDontSee('Send');
    }
}
