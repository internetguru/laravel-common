<?php

namespace Tests\Unit\Components;

use Tests\TestCase;

class InactiveTest extends TestCase
{
    public function test_it_looks_like_the_button_but_submits_nothing_and_says_why()
    {
        $html = $this->blade('<x-ig::inactive :hint="$hint" class="btn btn-link">Edit</x-ig::inactive>', ['hint' => 'Paused "now"']);

        $html->assertSee('type="button"', false);
        $html->assertSee('aria-disabled="true"', false);
        $html->assertSee('data-bs-title="Paused &quot;now&quot;"', false);
        $html->assertSee('class="ig-inactive btn btn-link"', false);
        $html->assertSeeText('Edit (Paused "now")');
    }

    public function test_a_submit_button_turns_inactive_only_with_a_reason()
    {
        $inactive = $this->blade('<x-ig::submit :inactive="$hint" class="extra" x-bind:disabled="! changed" wire:click="save" wire:key="row-1" disabled>Save</x-ig::submit>', ['hint' => 'Paused']);
        $inactive->assertSee('type="button"', false);
        $inactive->assertSee('class="ig-inactive btn btn-primary mt-3 extra"', false);
        $inactive->assertDontSee('x-bind:disabled', false);
        $inactive->assertDontSee('wire:click', false);
        $inactive->assertDontSee(' disabled', false);
        $inactive->assertSee('wire:key="row-1"', false);

        $active = $this->blade('<x-ig::submit :inactive="$hint">Save</x-ig::submit>', ['hint' => null]);
        $active->assertSee('type="submit"', false);
        $active->assertDontSee('inactive', false);
    }
}
