<?php

namespace InternetGuru\LaravelCommon\Support;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumber as ParsedNumber;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;

/**
 * Phone numbers are stored in E.164 (+420777123456) and shown the way people
 * write them (+420 777 123 456). Input without a country code takes the
 * default region's, see ig-common.phone.
 */
class PhoneNumber
{
    // Digits with the separators people type; letters would be read as a keypad
    private const ACCEPTED_INPUT = '/^\(?\+?[0-9\s()\-.\/]+$/';

    private const NO_BREAK_SPACES = '/[\x{00A0}\x{2007}\x{202F}]/u';

    // Voicemail is left out: its lengths would let a mistyped number through
    private const DIALABLE_TYPES = [
        PhoneNumberType::FIXED_LINE,
        PhoneNumberType::MOBILE,
        PhoneNumberType::TOLL_FREE,
        PhoneNumberType::PREMIUM_RATE,
        PhoneNumberType::SHARED_COST,
        PhoneNumberType::VOIP,
        PhoneNumberType::PERSONAL_NUMBER,
        PhoneNumberType::PAGER,
        PhoneNumberType::UAN,
    ];

    private const NANP_COUNTRY_CODE = 1;

    public static function toE164(?string $input, ?string $region = null): ?string
    {
        $number = self::parse($input, $region ?? self::defaultRegion());

        return $number && self::isDialable($number)
            ? self::util()->format($number, PhoneNumberFormat::E164)
            : null;
    }

    public static function isValid(?string $input, ?string $region = null): bool
    {
        return self::toE164($input, $region) !== null;
    }

    /**
     * A value that is not a phone number is returned as it is, so a row stored
     * before normalization still shows.
     */
    public static function format(?string $number): string
    {
        $parsed = self::parse($number, self::defaultRegion());
        if (! $parsed || ! self::isDialable($parsed)) {
            return trim((string) $number);
        }

        if ($parsed->getCountryCode() === self::NANP_COUNTRY_CODE) {
            return '+1 ' . self::util()->format($parsed, PhoneNumberFormat::NATIONAL);
        }

        return self::util()->format($parsed, PhoneNumberFormat::INTERNATIONAL);
    }

    public static function href(string $number): string
    {
        return 'tel:' . (self::toE164($number) ?? preg_replace('/[^0-9+]/', '', $number));
    }

    public static function example(?string $region = null): string
    {
        $region ??= self::defaultRegion() ?? 'US';
        $example = self::util()->getExampleNumberForType($region, PhoneNumberType::MOBILE);

        return $example ? self::format(self::util()->format($example, PhoneNumberFormat::E164)) : '';
    }

    /**
     * Resolves the region from the installation locale before any middleware
     * sets the visitor's locale, which overwrites app.locale.
     */
    public static function pinDefaultRegion(): void
    {
        // An empty string marks the region as resolved, so app.locale is not read again
        config(['ig-common.phone.default_region' => self::defaultRegion() ?? '']);
    }

    public static function defaultRegion(): ?string
    {
        $configured = config('ig-common.phone.default_region');
        if ($configured !== null) {
            return filled($configured) ? strtoupper($configured) : null;
        }

        $locale = (string) config('app.locale');
        if (preg_match('/^[a-z]{2,3}[_-]([A-Z]{2})$/i', $locale, $matches)) {
            return strtoupper($matches[1]);
        }

        return config("ig-common.phone.locale_regions.$locale");
    }

    private static function parse(?string $input, ?string $region): ?ParsedNumber
    {
        $input = trim((string) preg_replace(self::NO_BREAK_SPACES, ' ', (string) $input));
        if ($input === '' || ! preg_match(self::ACCEPTED_INPUT, $input)) {
            return null;
        }

        try {
            return self::util()->parse($input, $region);
        } catch (NumberParseException) {
            return null;
        }
    }

    private static function isDialable(ParsedNumber $number): bool
    {
        foreach (self::DIALABLE_TYPES as $type) {
            if (self::util()->isPossibleNumberForType($number, $type)) {
                return true;
            }
        }

        return false;
    }

    private static function util(): PhoneNumberUtil
    {
        return PhoneNumberUtil::getInstance();
    }
}
