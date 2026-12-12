<?php

namespace InternetGuru\LaravelCommon\Support;

use Closure;
use DateTimeZone;
use Exception;
use Illuminate\Support\Str;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumber as ParsedNumber;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;

/**
 * Phone numbers are stored in E.164 (+420777123456) and shown the way people
 * write them: +420 777 123 456, or 777 123 456 on a page in the default
 * region's language. Input without a country code takes the default region's,
 * see ig-common.phone.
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

    private static ?Closure $regionResolver = null;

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
     * A local number is shown without its country code; a value that is not a
     * phone number is returned as it is, so a row stored before normalization
     * still shows.
     */
    public static function format(?string $number): string
    {
        $parsed = self::parse($number, self::defaultRegion());
        if (! $parsed || ! self::isDialable($parsed)) {
            return trim((string) $number);
        }

        if (self::isLocal($parsed, self::defaultRegion())) {
            return self::util()->format($parsed, PhoneNumberFormat::NATIONAL);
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
     * Lets an application name its country, e.g. from a setting, when IG_PHONE_DEFAULT_REGION
     * is not set; returning null falls back to the installation locale. Null removes it.
     *
     * @param  (Closure(): ?string)|null  $resolver
     */
    public static function resolveDefaultRegionUsing(?Closure $resolver): void
    {
        self::$regionResolver = $resolver;
    }

    /**
     * Resolves the region of the installation locale before any middleware
     * sets the visitor's locale, which overwrites app.locale.
     */
    public static function pinDefaultRegion(): void
    {
        // An empty string marks the region as resolved, so app.locale is not read again
        config(['ig-common.phone.locale_region' => self::regionForLocale((string) config('app.locale')) ?? '']);
    }

    public static function defaultRegion(): ?string
    {
        $configured = config('ig-common.phone.default_region');
        if ($configured !== null) {
            return filled($configured) ? strtoupper($configured) : null;
        }

        $resolved = self::$regionResolver ? (self::$regionResolver)() : null;
        if (filled($resolved)) {
            return strtoupper($resolved);
        }

        $pinned = config('ig-common.phone.locale_region');
        if ($pinned !== null) {
            return filled($pinned) ? strtoupper($pinned) : null;
        }

        return self::regionForLocale((string) config('app.locale'));
    }

    /**
     * The country of a time zone, e.g. CZ for Europe/Prague; null for UTC or an unknown zone.
     */
    public static function regionForTimezone(?string $timezone): ?string
    {
        if (blank($timezone)) {
            return null;
        }

        try {
            $location = (new DateTimeZone($timezone))->getLocation();
        } catch (Exception) {
            return null;
        }

        $country = $location ? $location['country_code'] : null;

        return is_string($country) && preg_match('/^[A-Z]{2}$/', $country) ? $country : null;
    }

    /**
     * The country of a host's top-level domain when it is one of the ig-common.phone.locale_regions,
     * e.g. CZ for www.example.cz; null for a generic domain such as .io or for localhost.
     */
    public static function regionForHost(?string $host): ?string
    {
        $tld = strtoupper(Str::afterLast((string) $host, '.'));
        $regions = array_map(strtoupper(...), array_filter(config('ig-common.phone.locale_regions', []), filled(...)));

        return in_array($tld, $regions, true) ? $tld : null;
    }

    private static function regionForLocale(string $locale): ?string
    {
        if (preg_match('/^[a-z]{2,3}[_-]([A-Z]{2})$/i', $locale, $matches)) {
            return strtoupper($matches[1]);
        }

        $region = config("ig-common.phone.locale_regions.$locale");

        return filled($region) ? strtoupper($region) : null;
    }

    // A number of the app's own country, shown on a page in that country's language
    private static function isLocal(ParsedNumber $number, ?string $region): bool
    {
        return $region !== null
            && self::util()->getRegionCodeForNumber($number) === $region
            && self::regionForLocale(app()->getLocale()) === $region;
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
