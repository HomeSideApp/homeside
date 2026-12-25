<?php

namespace Tests\Unit\Inventory;

use App\Enums\Inventory\InventoryLocationType;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Services\Inventory\InventoryCodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class InventoryCodeGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_item_codes_are_sequential_per_household_and_zero_padded(): void
    {
        $first = Household::factory()->create();
        $second = Household::factory()->create();
        $generator = app(InventoryCodeGenerator::class);

        $this->assertSame('HS-INV-0001', $generator->nextItemCode($first->id));
        InventoryItem::factory()->forHousehold($first)->create(['code' => 'HS-INV-0001']);

        $this->assertSame('HS-INV-0002', $generator->nextItemCode($first->id));
        InventoryItem::factory()->forHousehold($first)->create(['code' => 'HS-INV-0002']);

        $this->assertSame('HS-INV-0003', $generator->nextItemCode($first->id));
        InventoryItem::factory()->forHousehold($first)->create(['code' => 'HS-INV-0003']);

        // The code column is globally unique: another household falls back to
        // the next globally free sequence value instead of colliding.
        $this->assertSame('HS-INV-0004', $generator->nextItemCode($second->id));
    }

    public function test_item_code_accepts_a_household_model(): void
    {
        $household = Household::factory()->create();

        $this->assertSame('HS-INV-0001', app(InventoryCodeGenerator::class)->nextItemCode($household));
    }

    public function test_location_codes_use_the_type_abbreviation_and_are_sequential_per_household(): void
    {
        $household = Household::factory()->create();
        $generator = app(InventoryCodeGenerator::class);

        $this->assertSame('LOC-HOM-01', $generator->nextLocationCode($household->id, InventoryLocationType::Home));
        InventoryLocation::factory()->create([
            'household_id' => $household->id,
            'type' => InventoryLocationType::Home,
            'qr_code' => 'LOC-HOM-01',
        ]);

        $this->assertSame('LOC-HOM-02', $generator->nextLocationCode($household->id, InventoryLocationType::Home));
        $this->assertSame('LOC-ROO-01', $generator->nextLocationCode($household->id, InventoryLocationType::Room));

        InventoryLocation::factory()->create([
            'household_id' => $household->id,
            'type' => InventoryLocationType::Room,
            'qr_code' => 'LOC-ROO-01',
        ]);

        $this->assertSame('LOC-ROO-02', $generator->nextLocationCode($household->id, InventoryLocationType::Room));
    }

    public function test_location_codes_fall_back_to_a_globally_free_value_on_collision(): void
    {
        $first = Household::factory()->create();
        $second = Household::factory()->create();
        InventoryLocation::factory()->create([
            'household_id' => $first->id,
            'type' => InventoryLocationType::Home,
            'qr_code' => 'LOC-HOM-01',
        ]);

        $this->assertSame(
            'LOC-HOM-02',
            app(InventoryCodeGenerator::class)->nextLocationCode($second->id, InventoryLocationType::Home),
        );
    }

    #[TestWith(['home', 'HOM'])]
    #[TestWith(['floor', 'FLO'])]
    #[TestWith(['room', 'ROO'])]
    #[TestWith(['cupboard', 'CUP'])]
    #[TestWith(['shelf', 'SHE'])]
    #[TestWith(['tray', 'TRA'])]
    #[TestWith(['drawer', 'DRA'])]
    #[TestWith(['box', 'BOX'])]
    #[TestWith(['garage', 'GAR'])]
    #[TestWith(['storage', 'STO'])]
    #[TestWith(['custom', 'CUS'])]
    public function test_location_type_abbreviations(string $value, string $abbreviation): void
    {
        $this->assertSame($abbreviation, InventoryLocationType::from($value)->abbreviation());
    }
}
