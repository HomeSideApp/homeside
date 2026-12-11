<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use HomeSide\SyncServer\Telemetry\SyncTelemetry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * La telemetría se escribe desde los motores del paquete, así que esta prueba
 * mira el efecto real: un pull y un push sobre la API dejan una fila cada uno
 * con los números de la respuesta y la identidad del cliente hasheada.
 */
class SyncTelemetryApiTest extends TestCase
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

    public function test_a_pull_writes_one_telemetry_row_with_the_rows_served(): void
    {
        $this->assertSame(0, DB::table('sync_telemetry')->count());

        $this->sync()->assertOk();

        $row = DB::table('sync_telemetry')->first();

        $this->assertNotNull($row);
        $this->assertSame('pull', $row->direction);
        $this->assertSame('ok', $row->status);
        // Identidad hasheada: nunca el id crudo del usuario.
        $this->assertSame(hash('sha256', (string) $this->user->id), $row->client_hash);
        // El bucket está alineado al ancho configurado.
        $this->assertSame(0, (int) date('i', strtotime((string) $row->bucket_start)) % (int) config('sync.telemetry.bucket_minutes'));
    }

    public function test_a_push_writes_one_telemetry_row_with_the_outcome_counters(): void
    {
        $this->assertSame(0, DB::table('sync_telemetry')->count());

        // Una operación fuera de la allowlist: el lote responde 200 y la fila
        // cuenta un rechazo, que es exactamente lo que el panel tiene que ver.
        $this->postJson(route('api.v1.sync.push'), [
            'operations' => [[
                'op_id' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
                'idempotency_key' => 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb',
                'method' => 'POST',
                'path' => '/v1/not-allowed',
                'body' => [],
            ]],
        ], ['Idempotency-Key' => 'cccccccc-cccc-4ccc-8ccc-cccccccccccc'])
            ->assertOk()
            ->assertJsonPath('data.results.0.status', 'rejected');

        $row = DB::table('sync_telemetry')->where('direction', 'push')->first();

        $this->assertNotNull($row);
        $this->assertSame('partial', $row->status);
        $this->assertSame(1, (int) $row->operations);
        $this->assertSame(0, (int) $row->applied);
        $this->assertSame(1, (int) $row->rejected);
        $this->assertSame(0, (int) $row->failed);
        $this->assertSame(hash('sha256', (string) $this->user->id), $row->client_hash);
    }

    public function test_the_summary_reports_the_rates_of_what_was_recorded(): void
    {
        $this->sync()->assertOk();

        $this->postJson(route('api.v1.sync.push'), [
            'operations' => [[
                'op_id' => 'dddddddd-dddd-4ddd-8ddd-dddddddddddd',
                'idempotency_key' => 'eeeeeeee-eeee-4eee-8eee-eeeeeeeeeeee',
                'method' => 'POST',
                'path' => '/v1/not-allowed',
                'body' => [],
            ]],
        ], ['Idempotency-Key' => 'ffffffff-ffff-4fff-8fff-ffffffffffff'])->assertOk();

        $summary = app(SyncTelemetry::class)->summary(now()->subHour());

        $this->assertSame(2, $summary['totals']['requests']);
        $this->assertSame(1, $summary['totals']['operations']);
        $this->assertSame(1, $summary['totals']['rejected']);
        $this->assertSame(1.0, (float) $summary['totals']['failure_rate']);
        $this->assertSame(1, $summary['totals']['clients']);
    }

    private function sync(): TestResponse
    {
        return $this->getJson(route('api.v1.sync.changes', ['limit' => 5]));
    }
}
