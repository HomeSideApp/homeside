<?php

namespace Tests\Feature\Sync;

use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\ListItem;
use App\Models\ShoppingList;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Covers that the offline push batch keeps classifying an unresolved staleness
 * conflict as `conflict`, exactly as a direct call answers it.
 */
class SyncPushConflictClassificationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private ShoppingList $list;

    private ListItem $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->user = User::factory()->create();
        $this->user->assignRole('user');

        $household = Household::factory()->create(['created_by' => $this->user->id]);
        HouseholdMember::create([
            'user_id' => $this->user->id,
            'household_id' => $household->id,
            'role' => 'admin',
            'joined_at' => now(),
        ]);
        $this->user->update(['active_household_id' => $household->id]);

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

    public function test_a_queued_stale_write_is_still_classified_as_conflict(): void
    {
        $version = $this->item->updated_at->toISOString();

        // La fila se movió en otro sitio después de que el dispositivo la leyera.
        $this->travel(5)->seconds();
        $this->item->update(['quantity' => 7]);

        $operation = $this->operation('PUT', $this->apiPath('api.v1.lists.items.update', [$this->list, $this->item]), [
            'quantity' => 3,
            'updated_at' => $version,
        ]);

        $results = $this->push([$operation])->assertOk()->json('data.results');

        $this->assertSame($operation['op_id'], $results[0]['op_id']);
        $this->assertSame('conflict', $results[0]['status']);
        $this->assertSame(409, $results[0]['status_code']);
        $this->assertSame('stale_write', $results[0]['body']['code']);
        $this->assertSame($this->item->id, $results[0]['body']['data']['id']);
        $this->assertSame(7.0, (float) $results[0]['body']['data']['quantity']);

        // Nada se escribió: el conflicto sigue siendo del usuario.
        $this->assertSame(7.0, $this->item->refresh()->quantity);
    }

    private function push(array $operations): TestResponse
    {
        return $this->postJson(
            route('api.v1.sync.push'),
            ['operations' => $operations],
            ['Idempotency-Key' => (string) Str::uuid()],
        );
    }

    /**
     * Build one queued operation with its own identifiers.
     *
     * @param  array<string, mixed>|null  $body  The operation payload, if any.
     * @return array<string, mixed> The operation envelope.
     */
    private function operation(string $method, string $path, ?array $body = null): array
    {
        $operation = [
            'op_id' => (string) Str::uuid(),
            'method' => $method,
            'path' => $path,
            'idempotency_key' => (string) Str::uuid(),
        ];

        if ($body !== null) {
            $operation['body'] = $body;
        }

        return $operation;
    }

    /**
     * The API-relative path a device queues, as the contract documents it.
     */
    private function apiPath(string $routeName, mixed $parameters = []): string
    {
        $path = (string) parse_url(route($routeName, $parameters), PHP_URL_PATH);

        return (string) preg_replace('#^/api#', '', $path);
    }
}
