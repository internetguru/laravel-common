<?php

namespace Tests\Unit\Rules;

use Illuminate\Support\Facades\Validator;
use InternetGuru\LaravelCommon\Rules\Phone;
use InternetGuru\LaravelCommon\Support\PhoneNumber;
use Tests\TestCase;

class PhoneTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['ig-common.phone.default_region' => 'CZ']);
    }

    public function test_passes_a_convertible_number()
    {
        $validator = Validator::make(['phone' => '777 123 456'], ['phone' => ['required', new Phone]]);

        $this->assertTrue($validator->passes());
    }

    public function test_fails_with_an_example_of_the_default_region()
    {
        $validator = Validator::make(['phone' => '12345'], ['phone' => ['required', new Phone]]);

        $this->assertTrue($validator->fails());
        $this->assertSame(
            __('ig-common::messages.validation.phone', ['example' => PhoneNumber::example()]),
            $validator->errors()->first('phone'),
        );
    }

    public function test_fails_a_value_that_is_not_a_string()
    {
        $validator = Validator::make(['phone' => ['777123456']], ['phone' => [new Phone]]);

        $this->assertTrue($validator->fails());
    }

    public function test_an_empty_optional_value_is_left_to_nullable()
    {
        $validator = Validator::make(['phone' => null], ['phone' => ['nullable', new Phone]]);

        $this->assertTrue($validator->passes());
    }

    public function test_a_field_validated_with_the_rule_is_sanitized_as_a_phone()
    {
        $validated = Validator::make(['contact' => '777 123-456'], ['contact' => ['required', new Phone]])->validate();

        $this->assertSame('777123456', $validated['contact']);
    }
}
