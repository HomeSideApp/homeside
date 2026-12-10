<?php

namespace Tests\Feature\Sync;

use App\Models\EconomicTransaction;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\ListItem;
use App\Models\ShoppingList;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use HomeSide\SyncServer\Resolvers\LastWriteWinsResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Sync\Resolvers\AcceptingResolver;
use Tests\Feature\Sync\Resolvers\CapturingResolver;
use Tests\Feature\Sync\Resolvers\MergingResolver;
use Tests\Feature\Sync\Resolvers\RejectingResolver;
use Tests\TestCase;

/**
 * Covers the pluggable conflict resolver layer of the stale-write guard: with
 * nothing registered a conflict is still a manual `409 stale_write`, and a host
 * that registers a resolver gets the answer it asked for.
 */
class SyncConflictResolverTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Household $household;

    private ShoppingList $list;

    private ListItem $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->user = User::factory()->create();
        $this->user->assignRole('user');

        $this->household = Household::factory()->create(['created_by' => $this->user->id]);
        HouseholdMember::create([
            'user_id' => $this->user->id,
            'household_id' => $this->household->id,
            'role' => 'admin',
            'joined_at' => now(),
        ]);
        $this->user->update(['active_household_id' => $this->household->id]);

        $this->list = ShoppingList::factory()->create([
            'created_by' => $this->user->id,
            'household_id' => null,
        ]);
        $this->item = ListItem::factory()->create([
            'list_id' => $this->list->id,
            'custom_name' => 'Leche',
            'quantity' => 1,
        ]);

        Sanctum::actingAs($this->user);
    }

    public function test_without_a_registered_resolver_a_stale_write_still_answers_the_manual_conflict(): void
    {
        $version = $this->item->updated_at->toISOString();

        // La fila se movió en otro sitio después de que el dispositivo la leyera.
        $this->travel(5)->seconds();
        $this->item->update(['quantity' => 7]);

        $response = $this->putJson(
            route('api.v1.lists.items.update', [$this->list, $this->item]),
            ['quantity' => 3],
            ['Idempotency-Key' => 'no-resolver', 'If-Unmodified-Since' => $version],
        );

        $response->assertStatus(409)
            ->assertJsonPath('code', 'stale_write')
            ->assertJsonPath('message', 'This record changed after the version this write is based on.')
            ->assertJsonPath('errors', [])
            ->assertJsonPath('data.id', $this->item->id)
            ->assertJsonPath('data.quantity', 7);

        // El cuerpo tiene exactamente las claves de siempre: nada nuevo se filtró.
        $this->assertSame(
            ['message', 'code', 'errors', 'data'],
            array_keys((array) $response->json()),
        );

        $this->assertSame(7.0, $this->item->refresh()->quantity);
    }

    public function test_a_registered_resolver_that_rejects_answers_the_same_manual_conflict(): void
    {
        config(['sync.conflict_resolvers' => ['list_item' => RejectingResolver::class]]);

        $version = $this->item->updated_at->toISOString();

        $this->travel(5)->seconds();
        $this->item->update(['quantity' => 7]);

        $this->putJson(
            route('api.v1.lists.items.update', [$this->list, $this->item]),
            ['quantity' => 3],
            ['Idempotency-Key' => 'rejecting-resolver', 'If-Unmodified-Since' => $version],
        )->assertStatus(409)
            ->assertJsonPath('code', 'stale_write')
            ->assertJsonPath('data.id', $this->item->id)
            ->assertJsonPath('data.quantity', 7);

        $this->assertSame(7.0, $this->item->refresh()->quantity);
    }

    public function test_a_registered_resolver_that_accepts_applies_the_incoming_write(): void
    {
        config(['sync.conflict_resolvers' => ['list_item' => AcceptingResolver::class]]);

        $version = $this->item->updated_at->toISOString();

        $this->travel(5)->seconds();
        $this->item->update(['quantity' => 7]);

        $this->putJson(
            route('api.v1.lists.items.update', [$this->list, $this->item]),
            ['quantity' => 3],
            ['Idempotency-Key' => 'accepting-resolver', 'If-Unmodified-Since' => $version],
        )->assertOk()->assertJsonPath('data.quantity', 3);

        $this->assertSame(3.0, $this->item->refresh()->quantity);
    }

    public function test_a_registered_resolver_that_merges_applies_the_merged_payload(): void
    {
        config(['sync.conflict_resolvers' => ['list_item' => MergingResolver::class]]);

        $version = $this->item->updated_at->toISOString();

        $this->travel(5)->seconds();
        $this->item->update(['quantity' => 7]);

        $this->putJson(
            route('api.v1.lists.items.update', [$this->list, $this->item]),
            ['quantity' => 3],
            ['Idempotency-Key' => 'merging-resolver', 'If-Unmodified-Since' => $version],
        )->assertOk()
            ->assertJsonPath('data.quantity', 42)
            ->assertJsonPath('data.notes', 'Fusionado por el resolver');

        $this->assertSame(42.0, $this->item->refresh()->quantity);
        $this->assertSame('Fusionado por el resolver', $this->item->notes);
    }

    public function test_a_non_stale_write_is_never_consulted_against_a_resolver(): void
    {
        // Si el middleware consultara al resolver también en una escritura sobre
        // la versión actual, este `reject()` la habría convertido en un 409.
        config(['sync.conflict_resolvers' => ['list_item' => RejectingResolver::class]]);

        $this->putJson(
            route('api.v1.lists.items.update', [$this->list, $this->item]),
            ['quantity' => 5],
            ['Idempotency-Key' => 'fresh-write', 'If-Unmodified-Since' => $this->item->updated_at->toISOString()],
        )->assertOk()->assertJsonPath('data.quantity', 5);

        $this->assertSame(5.0, $this->item->refresh()->quantity);
    }

    public function test_the_resolver_receives_the_live_row_the_payload_and_the_version(): void
    {
        config(['sync.conflict_resolvers' => ['list_item' => CapturingResolver::class]]);
        CapturingResolver::$last = null;

        $version = $this->item->updated_at->toISOString();

        $this->travel(5)->seconds();
        $this->item->update(['quantity' => 7]);

        $this->putJson(
            route('api.v1.lists.items.update', [$this->list, $this->item]),
            ['quantity' => 3],
            ['Idempotency-Key' => 'captured-context', 'If-Unmodified-Since' => $version],
        )->assertOk();

        $context = CapturingResolver::$last;

        $this->assertNotNull($context);
        $this->assertSame('list_item', $context->entityKey);
        $this->assertSame($this->item->id, $context->model->getKey());
        $this->assertSame(7.0, (float) $context->model->getAttribute('quantity'));
        $this->assertSame(3, $context->payload['quantity']);
        $this->assertSame($version, $context->version?->toISOString());
        $this->assertSame('captured-context', $context->operationId);
        $this->assertSame($this->user->id, $context->user?->id);
    }

    public function test_the_transaction_entity_has_its_own_registry_entry(): void
    {
        config(['sync.conflict_resolvers' => ['economic_transaction' => AcceptingResolver::class]]);

        $transaction = EconomicTransaction::factory()->createdBy($this->user)->create([
            'household_id' => null,
            'title' => 'Cena',
            'amount_minor' => 2000,
        ]);
        $version = $transaction->updated_at->toISOString();

        $this->travel(5)->seconds();
        $transaction->update(['title' => 'Cena editada en otro sitio']);

        $this->putJson(
            route('api.v1.economy.me.transactions.update', $transaction),
            ['title' => 'Cena local'],
            ['Idempotency-Key' => 'accepting-transaction-resolver', 'If-Unmodified-Since' => $version],
        )->assertOk()->assertJsonPath('data.title', 'Cena local');

        $this->assertSame('Cena local', $transaction->refresh()->title);
    }

    public function test_registering_the_list_item_entity_leaves_transactions_manual(): void
    {
        config(['sync.conflict_resolvers' => ['list_item' => AcceptingResolver::class]]);

        $transaction = EconomicTransaction::factory()->createdBy($this->user)->create([
            'household_id' => null,
            'title' => 'Cena',
            'amount_minor' => 2000,
        ]);
        $version = $transaction->updated_at->toISOString();

        $this->travel(5)->seconds();
        $transaction->update(['title' => 'Cena editada en otro sitio']);

        $this->putJson(
            route('api.v1.economy.me.transactions.update', $transaction),
            ['title' => 'Cena local'],
            ['Idempotency-Key' => 'manual-transaction', 'If-Unmodified-Since' => $version],
        )->assertStatus(409)->assertJsonPath('code', 'stale_write');

        $this->assertSame('Cena editada en otro sitio', $transaction->refresh()->title);
    }

    public function test_registering_last_write_wins_still_answers_the_manual_conflict_for_an_older_incoming_version(): void
    {
        // El middleware sólo consulta al resolver cuando la fila viva ya es más
        // nueva, así que registrar LWW no cambia el 409 manual.
        config(['sync.conflict_resolvers' => ['list_item' => LastWriteWinsResolver::class]]);

        $version = $this->item->updated_at->toISOString();

        $this->travel(5)->seconds();
        $this->item->update(['quantity' => 7]);

        $this->putJson(
            route('api.v1.lists.items.update', [$this->list, $this->item]),
            ['quantity' => 3],
            ['Idempotency-Key' => 'last-write-wins-older', 'If-Unmodified-Since' => $version],
        )->assertStatus(409)->assertJsonPath('code', 'stale_write');

        $this->assertSame(7.0, $this->item->refresh()->quantity);
    }
}
