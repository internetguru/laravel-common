<?php

namespace Tests\Unit\Rules;

use Illuminate\Support\Facades\Validator;
use InternetGuru\LaravelCommon\Rules\Uuid32;
use Tests\TestCase;

class Uuid32Test extends TestCase
{
    public function test_the_rule_object_and_the_string_rule_agree()
    {
        foreach ([[new Uuid32], 'uuid32'] as $rule) {
            $this->assertTrue(Validator::make(['code' => '1jdmpvjz396kq71efa7pwqac7c'], ['code' => $rule])->passes());
            $this->assertTrue(Validator::make(['code' => 'not a code'], ['code' => $rule])->fails());
        }
    }

    public function test_the_string_rule_speaks_the_locale_of_the_request()
    {
        app()->setLocale('cs');

        $validator = Validator::make(['code' => 'x'], ['code' => 'uuid32']);

        $this->assertSame('Neplatný formát kódu.', $validator->errors()->first('code'));
    }

    public function test_an_application_message_wins_over_the_package_one()
    {
        app('translator')->addLines(['validation.uuid32' => 'App says no.'], 'en');

        $validator = Validator::make(['code' => 'x'], ['code' => 'uuid32']);

        $this->assertSame('App says no.', $validator->errors()->first('code'));
    }

    public function test_an_inline_message_wins_over_the_package_one()
    {
        $validator = Validator::make(['code' => 'x'], ['code' => 'uuid32'], ['code.uuid32' => 'Inline no.']);

        $this->assertSame('Inline no.', $validator->errors()->first('code'));
    }
}
