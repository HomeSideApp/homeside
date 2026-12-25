<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\CreateInventoryItem;
use App\Actions\Inventory\ResolveInventoryCode;
use App\Actions\Inventory\ResolveInventoryEconomyLink;
use App\Actions\Inventory\UpdateInventoryItem;
use App\Data\Inventory\InventoryEconomyLinkData;
use App\Data\Inventory\InventoryItemData;
use App\Models\EconomicTransaction;
use App\Models\InventoryItem;
use App\Models\InventoryItemUnit;
use App\Models\InventoryLocation;
use App\Support\HouseholdAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Inventory\Concerns\InteractsWithInventory;
use Tests\TestCase;

class InventoryEconomyLinkAndScanActionsTest extends TestCase
{
    use InteractsWithInventory, RefreshDatabase;

    public function test_resolve_existing_transaction_and_new_expense_with_validation(): void
    {
        [$household, $user, $member] = $this->makeInventoryHousehold();
        $transaction = EconomicTransaction::factory()->forHousehold($household)->createdBy($user)->shared()->create([
            'currency' => 'EUR',
            'amount_minor' => 1200,
        ]);

        $resolver = app(ResolveInventoryEconomyLink::class);
        $this->assertSame($transaction->id, $resolver->execute(
            $household,
            $user,
            InventoryEconomyLinkData::fromArray(['economic_transaction_id' => $transaction->id]),
            1200,
            'EUR',
        ));

        try {
            $resolver->execute($household, $user, InventoryEconomyLinkData::fromArray([
                'economic_transaction_id' => $transaction->id,
            ]), null, 'USD');
            $this->fail('Currency mismatch should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('currency', $exception->errors());
        }

        try {
            $resolver->execute($household, $user, InventoryEconomyLinkData::fromArray([
                'economic_transaction_id' => $transaction->id,
                'new_expense' => ['title' => 'Both', 'amount' => 1],
            ]));
            $this->fail('Both modes should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('economic_transaction_id', $exception->errors());
        }

        [$otherHousehold, $otherUser] = $this->makeInventoryHousehold();
        $foreign = EconomicTransaction::factory()->forHousehold($otherHousehold)->createdBy($otherUser)->shared()->create();
        try {
            $resolver->execute($household, $user, InventoryEconomyLinkData::fromArray([
                'economic_transaction_id' => $foreign->id,
            ]));
            $this->fail('Foreign transaction should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('economic_transaction_id', $exception->errors());
        }

        $createdId = $resolver->execute($household, $user, InventoryEconomyLinkData::fromArray([
            'new_expense' => [
                'title' => 'Compra taladro',
                'amount_minor' => 4500,
                'currency' => 'EUR',
                'occurred_at' => '2026-06-01',
                'notes' => 'Inventario',
            ],
        ]));
        $created = EconomicTransaction::query()->findOrFail($createdId);
        $this->assertSame($household->id, $created->household_id);
        $this->assertSame('Compra taladro', $created->title);
        $this->assertSame(4500, $created->amount_minor);
        $this->assertSame('shared', $created->scope->value);
        $participant = $created->participants()->firstOrFail();
        $this->assertSame($member->id, $participant->household_member_id);
        $this->assertSame(4500, $participant->amount_minor);

        $household->modules()->where('module', 'economy')->update(['enabled' => false]);
        app(HouseholdAccess::class)->forget($user->id);
        try {
            $resolver->execute($household, $user, InventoryEconomyLinkData::fromArray([
                'new_expense' => ['title' => 'Sin economía', 'amount' => 10],
            ]));
            $this->fail('Economy module disabled should block new expense.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('new_expense', $exception->errors());
        }
    }

    public function test_create_item_with_new_expense_links_acquisition_and_installation_transactions(): void
    {
        [$household, $user] = $this->makeInventoryHousehold();
        $item = app(CreateInventoryItem::class)->execute($household, InventoryItemData::fromArray([
            'name' => 'Vitrocerámica',
            'quantity' => 1,
            'purchase_price_minor' => 25000,
            'currency' => 'EUR',
            'new_expense' => ['title' => 'Compra vitro', 'amount_minor' => 25000, 'currency' => 'EUR'],
            'installation_cost_minor' => 8000,
            'installation_new_expense' => ['title' => 'Instalación vitro', 'amount_minor' => 8000, 'currency' => 'EUR'],
        ]), $user);

        $this->assertNotNull($item->economic_transaction_id);
        $this->assertNotNull($item->installation_economic_transaction_id);
        $this->assertSame(2, EconomicTransaction::query()->where('household_id', $household->id)->count());
        $this->assertSame('Compra vitro', EconomicTransaction::query()->findOrFail($item->economic_transaction_id)->title);
        $this->assertSame('Instalación vitro', EconomicTransaction::query()->findOrFail($item->installation_economic_transaction_id)->title);
    }

    public function test_resolve_code_handles_codes_barcodes_deep_links_and_scoping(): void
    {
        [$household, $user, , $root] = $this->makeInventoryHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Bici', 'quantity' => 1, 'barcode' => '8412345678905']);
        $unit = InventoryItemUnit::factory()->forItem($item)->create(['qr_code' => $item->code.'-01']);
        [$otherHousehold, $otherUser] = $this->makeInventoryHousehold();

        $resolver = app(ResolveInventoryCode::class);
        $this->assertSame($item->id, $resolver->execute($item->code, $household)?->id);
        $this->assertSame($item->id, $resolver->execute('8412345678905', $household)?->id);
        $this->assertSame($item->id, $resolver->execute('homeside://inv/'.$item->code, $household)?->id);
        $this->assertSame($root->id, $resolver->execute($root->qr_code, $household)?->id);
        $this->assertSame($root->id, $resolver->execute('homeside://loc/'.$root->qr_code, $household)?->id);
        $this->assertSame($item->id, $resolver->execute($unit->qr_code, $household)?->id);
        $this->assertNull($resolver->execute('UNKNOWN', $household));
        $this->assertNull($resolver->execute($item->code, $otherHousehold));
        $this->assertTrue($resolver->execute($item->code) instanceof InventoryItem);
        $this->assertTrue($resolver->execute($root->qr_code) instanceof InventoryLocation);
    }

    public function test_update_item_clears_acquisition_and_installation_economy_links_when_sent_as_null(): void
    {
        [$household, $user, $member, $root] = $this->makeInventoryHousehold();
        $category = $this->makeCategory($household);
        $acquisition = EconomicTransaction::factory()->forHousehold($household)->createdBy($user)->shared()->create([
            'currency' => 'EUR',
            'amount_minor' => 1200,
        ]);
        $installation = EconomicTransaction::factory()->forHousehold($household)->createdBy($user)->shared()->create([
            'currency' => 'EUR',
            'amount_minor' => 500,
        ]);

        $item = app(CreateInventoryItem::class)->execute($household, InventoryItemData::fromArray([
            'name' => 'Caldera',
            'category_id' => $category->id,
            'quantity' => 1,
            'unit' => 'unit',
            'location_id' => $root->id,
            'economic_transaction_id' => $acquisition->id,
            'installation_economic_transaction_id' => $installation->id,
        ]), $user);

        $this->assertSame($acquisition->id, $item->economic_transaction_id);
        $this->assertSame($installation->id, $item->installation_economic_transaction_id);

        $updated = app(UpdateInventoryItem::class)->execute($item, InventoryItemData::fromArray([
            'name' => 'Caldera',
            'category_id' => $category->id,
            'quantity' => 1,
            'unit' => 'unit',
            'economic_transaction_id' => null,
            'installation_economic_transaction_id' => null,
        ]), $user);

        $this->assertNull($updated->economic_transaction_id);
        $this->assertNull($updated->installation_economic_transaction_id);

        $kept = app(UpdateInventoryItem::class)->execute($item->refresh(), InventoryItemData::fromArray([
            'name' => 'Caldera',
            'category_id' => $category->id,
            'quantity' => 1,
            'unit' => 'unit',
            'economic_transaction_id' => $acquisition->id,
        ]), $user);
        $this->assertSame($acquisition->id, $kept->economic_transaction_id);

        $omitted = app(UpdateInventoryItem::class)->execute($kept, InventoryItemData::fromArray([
            'name' => 'Caldera 2',
            'category_id' => $category->id,
            'quantity' => 2,
            'unit' => 'unit',
        ]), $user);
        $this->assertSame($acquisition->id, $omitted->economic_transaction_id);
    }
}
