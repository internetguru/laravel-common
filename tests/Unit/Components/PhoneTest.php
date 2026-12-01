<?php

namespace Tests\Unit\Components;

use Tests\TestCase;

class PhoneTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['ig-common.phone.default_region' => 'CZ']);
    }

    public function test_renders_a_dial_link_with_the_formatted_number()
    {
        $html = $this->blade('<x-ig::phone number="+420777123456" />');

        $html->assertSee('href="tel:+420777123456"', false);
        $html->assertSee('class="text-nowrap"', false);
        $html->assertSee('data-testid="phone"', false);
        $html->assertSee('+420 777 123 456');
    }

    public function test_renders_a_local_number_without_the_country_code_on_a_page_in_the_region_language()
    {
        app()->setLocale('cs');

        $html = $this->blade('<x-ig::phone number="+420771145001" />');

        $html->assertSee('href="tel:+420771145001"', false);
        $html->assertSee('>771 145 001<', false);
    }

    public function test_merges_extra_attributes()
    {
        $html = $this->blade('<x-ig::phone number="+12015550123" class="fw-bold" data-testid="customer-phone" />');

        $html->assertSee('class="text-nowrap fw-bold"', false);
        $html->assertSee('data-testid="customer-phone"', false);
        $html->assertSee('+1 (201) 555-0123');
    }

    public function test_renders_the_placeholder_without_a_number()
    {
        $this->blade('<x-ig::phone :number="null" />')->assertSee('—')->assertDontSee('<a', false);
        $this->blade('<x-ig::phone :number="null" empty="n/a" />')->assertSee('n/a');
    }
}
