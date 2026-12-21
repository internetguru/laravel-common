<?php

namespace Tests\Unit\Support;

use InternetGuru\LaravelCommon\Support\Uuid32;
use Symfony\Component\Uid\Ulid;
use Tests\TestCase;

class Uuid32Test extends TestCase
{
    // A version 4 UUID and its code as the 10.x generateBase32Uuid() encoded it
    private const UUID = '0c9b4b6e-5f1a-4d3b-9c2e-7a8f6e5d4c3b';

    private const CODE = '1jdmpvjz396kq71efa7pwqac7c';

    public function test_generate_makes_a_valid_code_that_converts_back_and_forth()
    {
        $code = Uuid32::generate();

        $this->assertTrue(Uuid32::isValid($code));
        $this->assertSame($code, Uuid32::fromUuid((string) Uuid32::toUuid($code)));
    }

    public function test_converts_a_known_uuid_both_ways()
    {
        $this->assertSame(self::CODE, Uuid32::fromUuid(self::UUID));
        $this->assertSame(self::UUID, Uuid32::toUuid(self::CODE));
        $this->assertSame(self::CODE, Uuid32::fromUuid(strtoupper(self::UUID)));
    }

    public function test_to_uuid_refuses_what_generate_could_not_have_made()
    {
        $this->assertNull(Uuid32::toUuid('not a code'));
        $this->assertNull(Uuid32::toUuid(self::CODE . "\n"));
        // Padding bits set: the last character of a generated code is a multiple of 4
        $this->assertNull(Uuid32::toUuid(substr(self::CODE, 0, 25) . '1'));
        $this->assertNull(Uuid32::toUuid('00000000000000000000000000'));
    }

    public function test_to_uuid_refuses_a_ulid_unless_its_bits_happen_to_fit()
    {
        $this->assertNull(Uuid32::toUuid('01jmabcdefghjkmnpqrstvwxyz'));
        // About one ULID in 256 is indistinguishable from a generated code
        $this->assertTrue(Ulid::isValid(strtoupper(self::CODE)));
        $this->assertSame(self::UUID, Uuid32::toUuid(self::CODE));
    }

    public function test_from_uuid_refuses_anything_but_a_version_4_uuid()
    {
        $this->assertNull(Uuid32::fromUuid('not-a-uuid'));
        $this->assertNull(Uuid32::fromUuid('01890a5d-ac96-774b-bcce-b302099a8057'));
        $this->assertNull(Uuid32::fromUuid('0c9b4b6e-5f1a-4d3b-1c2e-7a8f6e5d4c3b'));
    }

    public function test_is_valid_accepts_codes_and_ulids_only()
    {
        $this->assertTrue(Uuid32::isValid(self::CODE));
        $this->assertTrue(Uuid32::isValid(strtolower((new Ulid)->toBase32())));
        $this->assertFalse(Uuid32::isValid(strtoupper(self::CODE)));
        $this->assertFalse(Uuid32::isValid(substr(self::CODE, 1)));
        $this->assertFalse(Uuid32::isValid('ilou' . substr(self::CODE, 4)));
        $this->assertFalse(Uuid32::isValid(self::CODE . "\n"));
        $this->assertFalse(Uuid32::isValid(null));
        $this->assertFalse(Uuid32::isValid(['array']));
    }

    public function test_normalize_drops_what_people_type_around_a_code()
    {
        $this->assertSame(self::CODE, Uuid32::normalize(Uuid32::forHumans(self::CODE)));
        $this->assertSame('ab12c', Uuid32::normalize(' aB-1 2 č '));
    }

    public function test_normalize_reads_letters_that_look_like_digits_as_the_digits()
    {
        $this->assertSame('0110111', Uuid32::normalize('oilOIL1'));
        $this->assertSame(self::CODE, Uuid32::normalize(strtr(Uuid32::forHumans(self::CODE), '01', 'OI')));
    }

    public function test_codes_generated_at_once_differ_in_at_least_half_their_positions()
    {
        $codes = array_map(fn () => Uuid32::generate(), range(1, 10));

        foreach ($codes as $i => $code) {
            foreach (array_slice($codes, $i + 1) as $other) {
                $differing = count(array_diff_assoc(str_split($code), str_split($other)));
                // Random codes share about 1 position on average; consecutive ULIDs differ in 1 or 2
                $this->assertGreaterThanOrEqual(13, $differing, "$code and $other are too alike");
            }
        }
    }

    public function test_formats_for_humans()
    {
        $this->assertSame('1JDM-PVJZ39-6KQ71E-FA7PWQ-AC7C', Uuid32::forHumans(self::CODE));
        $this->assertSame('WQ-AC7C', Uuid32::shortForHumans(self::CODE));
    }
}
