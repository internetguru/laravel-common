<?php

namespace Tests\Unit\Components;

use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PrintButtonTest extends TestCase
{
    public function test_prints_the_default_element_with_the_default_look()
    {
        $html = $this->blade('<x-ig::print-button />');

        $html->assertSee("printElement('#print-content')", false);
        $html->assertSee('class="btn btn-ico btn-outline-primary"', false);
        $html->assertSee(__('ig-common::layouts.print'));
    }

    #[TestWith(['button-class'])]
    #[TestWith(['buttonClass'])]
    public function test_takes_the_classes_of_the_button_in_either_spelling(string $attribute)
    {
        $html = $this->blade('<x-ig::print-button ' . $attribute . '="dropdown-item" class="me-2" type="button" />');

        $html->assertSee('class="dropdown-item me-2"', false);
        $html->assertSee('type="button"', false);
        $html->assertDontSee('btn-outline-primary', false);
        $html->assertDontSee($attribute . '=', false);
    }
}
