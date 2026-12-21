<?php

namespace Tests\Unit\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InternetGuru\LaravelCommon\Support\Uuid32;
use InternetGuru\LaravelCommon\Traits\HasUuid32Key;
use Tests\TestCase;

class KeyedTicket extends Model
{
    use HasUuid32Key;

    public $timestamps = false;

    protected $table = 'keyed_tickets';

    protected $guarded = [];
}

class HasUuid32KeyTest extends TestCase
{
    private const LEGACY_KEY = '01jmabcdefghjkmnpqrstvwxyz';

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('keyed_tickets', function (Blueprint $table) {
            $table->char('id', 26)->primary();
            $table->string('name')->nullable();
        });
    }

    public function test_a_new_model_gets_a_random_uuid32_key()
    {
        $first = KeyedTicket::create();
        $second = KeyedTicket::create();

        $this->assertNotNull(Uuid32::toUuid($first->getKey()));
        $this->assertNotSame($first->getKey(), $second->getKey());
        $this->assertSame($first->getKey(), KeyedTicket::find($first->getKey())?->getKey());
    }

    public function test_the_key_is_a_string_that_does_not_increment()
    {
        $ticket = new KeyedTicket;

        $this->assertSame('string', $ticket->getKeyType());
        $this->assertFalse($ticket->getIncrementing());
    }

    public function test_a_key_given_on_creation_is_kept()
    {
        $this->assertSame(self::LEGACY_KEY, KeyedTicket::create(['id' => self::LEGACY_KEY])->getKey());
    }

    public function test_route_binding_finds_an_older_time_ordered_key()
    {
        KeyedTicket::create(['id' => self::LEGACY_KEY, 'name' => 'old']);

        $this->assertSame('old', (new KeyedTicket)->resolveRouteBinding(self::LEGACY_KEY)?->name);
    }

    public function test_route_binding_refuses_a_value_that_is_no_code_before_querying()
    {
        $this->expectException(ModelNotFoundException::class);

        (new KeyedTicket)->resolveRouteBinding('42');
    }

    public function test_foreign_uuid32_makes_a_26_character_column()
    {
        $column = (new Blueprint(DB::connection(), 'stubs'))->foreignUuid32('ticket_id');

        $this->assertSame(['type' => 'char', 'name' => 'ticket_id', 'length' => 26], $column->getAttributes());
    }

    public function test_foreign_uuid32_for_references_the_model_key()
    {
        Schema::create('ticket_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid32For(KeyedTicket::class)->constrained()->cascadeOnDelete();
        });

        $foreignKey = Schema::getForeignKeys('ticket_notes')[0];

        $this->assertSame(['keyed_ticket_id'], $foreignKey['columns']);
        $this->assertSame('keyed_tickets', $foreignKey['foreign_table']);
        $this->assertSame(['id'], $foreignKey['foreign_columns']);
    }
}
