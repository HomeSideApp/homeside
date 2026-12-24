<?php

namespace Tests\Feature\Api\V1;

use App\Models\EconomicAccount;
use App\Models\PaymentMethod;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PaymentMethodApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->user = User::factory()->create();
        $this->user->assignRole('user');
    }

    public function test_index_returns_global_and_own_methods_with_usage_counts(): void
    {
        $global = PaymentMethod::factory()->global()->create(['name' => 'Efectivo', 'slug' => 'efectivo']);
        $own = PaymentMethod::factory()->forUser($this->user)->create(['name' => 'Mi Bizum', 'slug' => 'mi-bizum']);
        PaymentMethod::factory()->forUser(User::factory()->create())->create(['name' => 'Ajena', 'slug' => 'ajena']);

        EconomicAccount::factory()->forUser($this->user)->withPaymentMethods([$own])->create();

        Sanctum::actingAs($this->user);

        $response = $this->getJson(route('api.v1.economy.me.payment-methods.index'))->assertOk();
        $methods = collect($response->json('data'));

        $this->assertTrue($methods->contains(fn ($m) => $m['id'] === $global->id && $m['origin'] === 'global'));
        $this->assertFalse($methods->contains(fn ($m) => $m['slug'] === 'ajena'));

        $personal = $methods->firstWhere('slug', 'mi-bizum');
        $this->assertNotNull($personal);
        $this->assertSame('personal', $personal['origin']);
        $this->assertSame(1, $personal['accounts_count']);
        $this->assertArrayHasKey('kind_label', $personal);
    }

    public function test_store_generates_a_unique_slug_and_update_changes_the_method(): void
    {
        PaymentMethod::factory()->global()->create(['slug' => 'bizum-api']);
        Sanctum::actingAs($this->user);

        $first = $this->postJson(route('api.v1.economy.me.payment-methods.store'), [
            'name' => 'Bizum API',
            'kind' => 'digital_wallet',
        ])->assertCreated()
            ->assertJsonPath('data.origin', 'personal')
            ->assertJsonPath('data.slug', 'bizum-api-2');

        $second = $this->postJson(route('api.v1.economy.me.payment-methods.store'), [
            'name' => 'Bizum API',
            'kind' => 'digital_wallet',
        ])->assertCreated();

        $this->assertNotSame($first->json('data.slug'), $second->json('data.slug'));

        $id = $first->json('data.id');

        $this->putJson(route('api.v1.economy.me.payment-methods.update', $id), [
            'name' => 'Bizum editado',
            'kind' => 'bank_transfer',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Bizum editado')
            ->assertJsonPath('data.kind', 'bank_transfer');

        $this->assertDatabaseHas('payment_methods', [
            'id' => $id,
            'name' => 'Bizum editado',
            'kind' => 'bank_transfer',
        ]);
    }

    public function test_global_methods_are_immutable_for_regular_users(): void
    {
        $global = PaymentMethod::factory()->global()->create(['name' => 'Efectivo']);
        Sanctum::actingAs($this->user);

        $this->putJson(route('api.v1.economy.me.payment-methods.update', $global->id), [
            'name' => 'Cambiado',
            'kind' => 'cash',
        ])->assertForbidden();

        $this->deleteJson(route('api.v1.economy.me.payment-methods.destroy', $global->id))
            ->assertForbidden();

        $this->assertDatabaseHas('payment_methods', ['id' => $global->id, 'name' => 'Efectivo']);
    }

    public function test_other_users_methods_cannot_be_changed_or_deleted(): void
    {
        $foreign = PaymentMethod::factory()->forUser(User::factory()->create())->create();
        Sanctum::actingAs($this->user);

        $this->putJson(route('api.v1.economy.me.payment-methods.update', $foreign->id), [
            'name' => 'Robado',
            'kind' => 'cash',
        ])->assertForbidden();
        $this->deleteJson(route('api.v1.economy.me.payment-methods.destroy', $foreign->id))
            ->assertForbidden();

        $this->assertDatabaseHas('payment_methods', ['id' => $foreign->id]);
    }

    public function test_delete_is_blocked_while_the_method_is_used_by_an_account(): void
    {
        $method = PaymentMethod::factory()->forUser($this->user)->create();
        EconomicAccount::factory()->forUser($this->user)->withPaymentMethods([$method])->create();
        Sanctum::actingAs($this->user);

        $this->deleteJson(route('api.v1.economy.me.payment-methods.destroy', $method->id))
            ->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors(['name']);

        $this->assertDatabaseHas('payment_methods', ['id' => $method->id]);
    }

    public function test_delete_removes_an_unused_own_method(): void
    {
        $method = PaymentMethod::factory()->forUser($this->user)->create();
        Sanctum::actingAs($this->user);

        $this->deleteJson(route('api.v1.economy.me.payment-methods.destroy', $method->id))
            ->assertNoContent();

        $this->assertDatabaseMissing('payment_methods', ['id' => $method->id]);
    }
}
