<?php

namespace Tests\Unit\Support;

use InternetGuru\LaravelCommon\Support\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PhoneNumberTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['ig-common.phone.default_region' => 'CZ']);
    }

    protected function tearDown(): void
    {
        PhoneNumber::resolveDefaultRegionUsing(null);
        parent::tearDown();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function convertible(): array
    {
        return [
            'national with spaces' => ['777 123 456', '+420777123456'],
            'national digits' => ['777123456', '+420777123456'],
            'national with a dash' => ['777 123-456', '+420777123456'],
            'country code with spaces' => ['+420 777 123 456', '+420777123456'],
            'international prefix 00' => ['00420777123456', '+420777123456'],
            'already E.164' => ['+420777123456', '+420777123456'],
            'unassigned range of the right length' => ['+420 123 456 789', '+420123456789'],
            'us' => ['+1 (201) 555-0123', '+12015550123'],
            'germany' => ['+49 30 123456', '+4930123456'],
            'united kingdom' => ['+44 20 7946 0000', '+442079460000'],
            'surrounding whitespace' => ['  777 123 456 ', '+420777123456'],
            'no-break spaces' => ["+420\u{00A0}777\u{202F}123 456", '+420777123456'],
            'country code in parentheses' => ['(+420) 777 123 456', '+420777123456'],
        ];
    }

    #[DataProvider('convertible')]
    public function test_converts_input_to_e164(string $input, string $expected)
    {
        $this->assertSame($expected, PhoneNumber::toE164($input));
        $this->assertTrue(PhoneNumber::isValid($input));
    }

    /**
     * @return array<string, array{string|null}>
     */
    public static function inconvertible(): array
    {
        return [
            'null' => [null],
            'empty' => [''],
            'too short' => ['12345'],
            'too long for the region' => ['777123456789'],
            'trunk prefix the region does not use' => ['(02) 1234-5678'],
            'too short with a country code' => ['+4201234'],
            'unknown country code' => ['+999 123 456'],
            'letters' => ['+420 777123456abc'],
            'a note' => ['call after 5'],
            'extension' => ['+420 777 123 456 ext 5'],
        ];
    }

    #[DataProvider('inconvertible')]
    public function test_rejects_input_that_is_not_a_phone_number(?string $input)
    {
        $this->assertNull(PhoneNumber::toE164($input));
        $this->assertFalse(PhoneNumber::isValid($input));
    }

    public function test_an_explicit_region_wins_over_the_default()
    {
        $this->assertSame('+12015550123', PhoneNumber::toE164('201 555 0123', 'US'));
    }

    public function test_national_input_is_rejected_without_a_region()
    {
        config(['ig-common.phone.default_region' => null, 'app.locale' => 'en']);

        $this->assertNull(PhoneNumber::toE164('777 123 456'));
        $this->assertSame('+420777123456', PhoneNumber::toE164('+420 777 123 456'));
    }

    public function test_pinned_region_ignores_the_visitor_locale()
    {
        config(['ig-common.phone.default_region' => null, 'app.locale' => 'cs']);
        PhoneNumber::pinDefaultRegion();

        app()->setLocale('en');

        $this->assertSame('CZ', PhoneNumber::defaultRegion());
        $this->assertSame('+420777123456', PhoneNumber::toE164('777 123 456'));
    }

    public function test_an_unresolved_region_stays_unresolved_after_the_pin()
    {
        config(['ig-common.phone.default_region' => null, 'app.locale' => 'en']);
        PhoneNumber::pinDefaultRegion();

        app()->setLocale('cs');

        $this->assertNull(PhoneNumber::defaultRegion());
        $this->assertNull(PhoneNumber::toE164('777 123 456'));
    }

    public function test_default_region_comes_from_the_config_first()
    {
        config(['ig-common.phone.default_region' => 'sk', 'app.locale' => 'cs']);

        $this->assertSame('SK', PhoneNumber::defaultRegion());
    }

    public function test_default_region_falls_back_to_the_locale_map()
    {
        config(['ig-common.phone.default_region' => null, 'ig-common.phone.locale_region' => null, 'app.locale' => 'cs']);

        $this->assertSame('CZ', PhoneNumber::defaultRegion());
    }

    public function test_default_region_falls_back_to_the_locale_suffix()
    {
        config(['ig-common.phone.default_region' => null, 'ig-common.phone.locale_region' => null, 'app.locale' => 'en_US']);

        $this->assertSame('US', PhoneNumber::defaultRegion());
    }

    public function test_resolved_region_is_used_without_a_configured_one()
    {
        config(['ig-common.phone.default_region' => null, 'app.locale' => 'en']);
        PhoneNumber::pinDefaultRegion();
        PhoneNumber::resolveDefaultRegionUsing(fn () => 'dk');

        $this->assertSame('DK', PhoneNumber::defaultRegion());
        $this->assertSame('+4520123456', PhoneNumber::toE164('20 12 34 56'));
    }

    public function test_configured_region_wins_over_the_resolved_one()
    {
        config(['ig-common.phone.default_region' => 'sk']);
        PhoneNumber::resolveDefaultRegionUsing(fn () => 'DK');

        $this->assertSame('SK', PhoneNumber::defaultRegion());
    }

    public function test_resolved_region_wins_over_the_installation_locale()
    {
        config(['ig-common.phone.default_region' => null, 'app.locale' => 'cs']);
        PhoneNumber::pinDefaultRegion();
        PhoneNumber::resolveDefaultRegionUsing(fn () => 'DK');

        $this->assertSame('DK', PhoneNumber::defaultRegion());
    }

    public function test_an_unresolved_region_falls_back_to_the_installation_locale()
    {
        config(['ig-common.phone.default_region' => null, 'app.locale' => 'cs']);
        PhoneNumber::pinDefaultRegion();
        PhoneNumber::resolveDefaultRegionUsing(fn () => null);

        $this->assertSame('CZ', PhoneNumber::defaultRegion());
    }

    /**
     * @return array<string, array{string|null, string|null}>
     */
    public static function hosts(): array
    {
        return [
            'country domain' => ['www.example.cz', 'CZ'],
            'subdomain of a country domain' => ['shop.example.dk', 'DK'],
            'upper-case host' => ['WWW.EXAMPLE.CZ', 'CZ'],
            'fully qualified with a trailing dot' => ['www.example.cz.', 'CZ'],
            'country outside the locale map' => ['www.example.fr', null],
            'generic domain' => ['www.example.io', null],
            'localhost' => ['localhost', null],
            'no host' => [null, null],
        ];
    }

    #[DataProvider('hosts')]
    public function test_region_of_a_host(?string $host, ?string $region)
    {
        $this->assertSame($region, PhoneNumber::regionForHost($host));
    }

    /**
     * @return array<string, array{string|null, string|null}>
     */
    public static function timezones(): array
    {
        return [
            'czech' => ['Europe/Prague', 'CZ'],
            'danish' => ['Europe/Copenhagen', 'DK'],
            'american' => ['America/New_York', 'US'],
            'utc' => ['UTC', null],
            'unknown' => ['Nowhere/City', null],
            'empty' => ['', null],
            'missing' => [null, null],
        ];
    }

    #[DataProvider('timezones')]
    public function test_region_of_a_timezone(?string $timezone, ?string $region)
    {
        $this->assertSame($region, PhoneNumber::regionForTimezone($timezone));
    }

    public function test_default_region_is_null_for_a_language_without_a_country()
    {
        config(['ig-common.phone.default_region' => null, 'ig-common.phone.locale_region' => null, 'app.locale' => 'en']);

        $this->assertNull(PhoneNumber::defaultRegion());
    }

    /**
     * @return array<string, array{string|null, string}>
     */
    public static function formatted(): array
    {
        return [
            'czech' => ['+420777123456', '+420 777 123 456'],
            'us' => ['+12015550123', '+1 (201) 555-0123'],
            'germany' => ['+4930123456', '+49 30 123456'],
            'united kingdom' => ['+442079460000', '+44 20 7946 0000'],
            'not normalized yet' => ['777 123 456', '+420 777 123 456'],
            'not a phone number' => ['call after 5', 'call after 5'],
            'too short to dial' => ['12345', '12345'],
            'null' => [null, ''],
        ];
    }

    #[DataProvider('formatted')]
    public function test_formats_for_people(?string $number, string $expected)
    {
        $this->assertSame($expected, PhoneNumber::format($number));
    }

    public function test_local_number_drops_the_country_code_on_a_page_in_the_region_language()
    {
        app()->setLocale('cs');

        $this->assertSame('777 123 456', PhoneNumber::format('+420777123456'));
        $this->assertSame('+1 (201) 555-0123', PhoneNumber::format('+12015550123'));
        $this->assertSame('+49 30 123456', PhoneNumber::format('+4930123456'));
        $this->assertStringStartsNotWith('+', PhoneNumber::example());
    }

    public function test_a_local_number_shown_without_the_country_code_converts_back()
    {
        app()->setLocale('cs');

        $this->assertSame('+420777123456', PhoneNumber::toE164(PhoneNumber::format('+420777123456')));
        $this->assertTrue(PhoneNumber::isValid(PhoneNumber::example()));
    }

    public function test_a_locale_with_the_region_suffix_counts_as_the_region_language()
    {
        app()->setLocale('cs_CZ');
        $this->assertSame('777 123 456', PhoneNumber::format('+420777123456'));

        config(['ig-common.phone.default_region' => 'US']);
        app()->setLocale('en_US');
        $this->assertSame('(201) 555-0123', PhoneNumber::format('+12015550123'));
    }

    public function test_a_local_number_keeps_the_trunk_prefix_of_its_region()
    {
        config(['ig-common.phone.default_region' => 'DE']);
        app()->setLocale('de');

        $this->assertSame('030 123456', PhoneNumber::format('+4930123456'));
        $this->assertSame('+4930123456', PhoneNumber::toE164('030 123456'));
    }

    public function test_a_number_of_another_country_sharing_the_calling_code_keeps_it()
    {
        config(['ig-common.phone.default_region' => 'US']);
        app()->setLocale('en_US');

        $this->assertSame('+1 (416) 555-0123', PhoneNumber::format('+14165550123'));
    }

    public function test_local_number_keeps_the_country_code_on_a_page_in_another_language()
    {
        app()->setLocale('en');

        $this->assertSame('+420 777 123 456', PhoneNumber::format('+420777123456'));
    }

    public function test_numbers_keep_the_country_code_without_a_default_region()
    {
        config(['ig-common.phone.default_region' => '']);
        app()->setLocale('cs');

        $this->assertSame('+420 777 123 456', PhoneNumber::format('+420777123456'));
    }

    public function test_href_dials_the_e164_number()
    {
        $this->assertSame('tel:+420777123456', PhoneNumber::href('+420777123456'));
        $this->assertSame('tel:+420777123456', PhoneNumber::href('777 123 456'));
        $this->assertSame('tel:5', PhoneNumber::href('call after 5'));
    }

    public function test_example_follows_the_region()
    {
        $this->assertStringStartsWith('+420 ', PhoneNumber::example());
        $this->assertStringStartsWith('+1 (', PhoneNumber::example('US'));
    }
}
