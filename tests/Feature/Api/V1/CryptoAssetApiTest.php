<?php

namespace Tests\Feature\Api\V1;

use App\Models\CryptoAsset;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CryptoAssetApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_crypto_assets_are_listed_for_account_creation(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('user');

        $btc = CryptoAsset::factory()->create(['symbol' => 'BTC', 'name' => 'Bitcoin', 'decimal_places' => 8]);
        $eth = CryptoAsset::factory()->create(['symbol' => 'ETH', 'name' => 'Ethereum', 'decimal_places' => 18]);
        CryptoAsset::factory()->create(['symbol' => 'OLD', 'name' => 'Inactive', 'is_active' => false]);

        Sanctum::actingAs($user);

        $response = $this->getJson(route('api.v1.economy.crypto-assets.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $btc->id)
            ->assertJsonPath('data.0.symbol', 'BTC')
            ->assertJsonPath('data.0.decimal_places', 8)
            ->assertJsonPath('data.1.id', $eth->id);

        $this->assertSame(
            ['id', 'symbol', 'name', 'decimal_places'],
            array_keys($response->json('data.0')),
        );
    }

    public function test_crypto_assets_require_authentication(): void
    {
        $this->getJson(route('api.v1.economy.crypto-assets.index'))
            ->assertUnauthorized()
            ->assertJsonPath('code', 'unauthenticated');
    }
}
