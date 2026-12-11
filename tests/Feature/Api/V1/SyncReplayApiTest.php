<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use HomeSide\SyncServer\Replay\ReplayOperation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * El replay de una operación capturada: el paquete la guarda al pasar por el
 * lote, el resolvedor del host traduce `--as` a un usuario y la operación se
 * re-ejecuta con identidad nueva, dejando la fila de auditoría.
 */
class SyncReplayApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->user = User::factory()->create();
        $this->user->assignRole('user');

        Sanctum::actingAs($this->user);
    }

    public function test_a_pushed_operation_is_captured_with_its_body_and_outcome(): void
    {
        $this->pushList('Replay capture');

        $row = DB::table('sync_push_operations')->first();

        $this->assertNotNull($row);
        $this->assertSame('/v1/lists', $row->path);
        $this->assertSame('POST', $row->method);
        $this->assertSame('applied', $row->status);
        $this->assertSame(201, (int) $row->status_code);
        $this->assertSame('Replay capture', json_decode((string) $row->body, true)['name']);
        $this->assertNotNull($row->batch_id);
    }

    public function test_a_replay_runs_as_the_resolved_user_and_leaves_an_audit_row(): void
    {
        $this->pushList('Replay source');

        $opId = (string) DB::table('sync_push_operations')->value('op_id');

        config(['sync.replay.enabled' => true]);

        $result = app(ReplayOperation::class)->apply($opId, 'ops', (string) $this->user->id);

        $this->assertTrue($result['authenticated'], 'El replay corrió con identidad.');
        $this->assertSame('applied', $result['status']);
        $this->assertNotSame($opId, $result['new_op_id'], 'La operación replicada lleva identidad nueva.');

        $audit = DB::table('sync_push_replays')->first();

        $this->assertNotNull($audit);
        $this->assertSame($opId, $audit->source_op_id);
        $this->assertSame($result['new_op_id'], $audit->new_op_id);
        $this->assertSame((string) $this->user->id, $audit->actor);
        $this->assertSame('applied', $audit->status);

        // El replay escribe de verdad: ahora hay dos listas con ese nombre.
        $this->assertSame(2, DB::table('shopping_lists')->where('name', 'Replay source')->count());
    }

    public function test_a_replay_is_refused_while_the_switch_is_off(): void
    {
        $this->pushList('Replay off');

        $opId = (string) DB::table('sync_push_operations')->value('op_id');

        $this->expectException(\RuntimeException::class);

        app(ReplayOperation::class)->apply($opId, 'ops', (string) $this->user->id);
    }

    private function pushList(string $name): void
    {
        $this->postJson(route('api.v1.sync.push'), [
            'operations' => [[
                'op_id' => (string) Str::uuid(),
                'idempotency_key' => (string) Str::uuid(),
                'method' => 'POST',
                'path' => '/v1/lists',
                'body' => ['name' => $name, 'type' => 'personal'],
            ]],
        ], ['Idempotency-Key' => (string) Str::uuid()])
            ->assertOk()
            ->assertJsonPath('data.results.0.status', 'applied');
    }
}
