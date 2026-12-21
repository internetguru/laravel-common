<?php

namespace InternetGuru\LaravelCommon\Support;

use Illuminate\Support\Str;

// UUID bits first, two zero bits of padding last; a time-ordered key of the same format pads first, so toUuid() refuses nearly all
class Uuid32
{
    private const ALPHABET = '0123456789abcdefghjkmnpqrstvwxyz';

    private const PATTERN = '/^[0-9a-hjkmnp-tv-z]{26}$/D';

    public static function generate(): string
    {
        return self::encode(Str::uuid()->getBytes());
    }

    public static function isValid(mixed $value): bool
    {
        return is_string($value) && preg_match(self::PATTERN, $value) === 1;
    }

    /**
     * The stored form of a code typed by hand: dashes, spaces and case dropped, and O, I and L read as the digits they resemble.
     */
    public static function normalize(string $value): string
    {
        return strtr(strtolower((string) preg_replace('/[^a-z0-9]/i', '', Str::ascii($value))), 'oil', '011');
    }

    public static function forHumans(string $value): string
    {
        return strtoupper(substr($value, 0, 4)
            . '-' . substr($value, 4, 6)
            . '-' . substr($value, 10, 6)
            . '-' . substr($value, 16, 6)
            . '-' . substr($value, 22));
    }

    public static function shortForHumans(string $value): string
    {
        return substr(self::forHumans($value), -7);
    }

    /**
     * The RFC 4122 form of a value made by generate(), or null for any other.
     */
    public static function toUuid(string $value): ?string
    {
        if (! self::isValid($value)) {
            return null;
        }

        $bits = '';
        foreach (str_split($value) as $char) {
            $bits .= str_pad(decbin((int) strpos(self::ALPHABET, $char)), 5, '0', STR_PAD_LEFT);
        }

        if (! str_ends_with($bits, '00')) {
            return null;
        }

        $hex = '';
        foreach (str_split(substr($bits, 0, 128), 4) as $nibble) {
            $hex .= dechex((int) bindec($nibble));
        }

        return self::isVersion4($hex) ? self::formatUuid($hex) : null;
    }

    /**
     * The value generate() would have made of a version 4 UUID, or null for any other.
     */
    public static function fromUuid(string $uuid): ?string
    {
        $hex = strtolower(str_replace('-', '', $uuid));

        if (! Str::isUuid($uuid) || ! self::isVersion4($hex)) {
            return null;
        }

        return self::encode((string) hex2bin($hex));
    }

    private static function encode(string $bytes): string
    {
        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $encoded = '';
        foreach (str_split($bits, 5) as $chunk) {
            $encoded .= self::ALPHABET[(int) bindec(str_pad($chunk, 5, '0', STR_PAD_RIGHT))];
        }

        return $encoded;
    }

    private static function isVersion4(string $hex): bool
    {
        return $hex[12] === '4' && in_array($hex[16], ['8', '9', 'a', 'b'], true);
    }

    private static function formatUuid(string $hex): string
    {
        return substr($hex, 0, 8)
            . '-' . substr($hex, 8, 4)
            . '-' . substr($hex, 12, 4)
            . '-' . substr($hex, 16, 4)
            . '-' . substr($hex, 20);
    }
}
