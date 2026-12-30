<?php

namespace Tests\Feature\Tasks;

use App\Actions\Households\CreateHousehold;
use App\Data\Households\CreateHouseholdData;
use App\Enums\HouseholdAccessProfile;
use App\Enums\HouseholdModule;
use App\Http\Requests\UpdateHouseholdMemberPermissionsRequest;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\User;
use App\Support\HouseholdAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class TasksHouseholdModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_tasks_module_enum_config_and_translations_are_wired(): void
    {
        $this->assertSame('tasks', HouseholdModule::Tasks->value);
        $this->assertSame('Tasks', HouseholdModule::Tasks->label());
        $this->assertNotSame('', HouseholdModule::Tasks->description());
        $this->assertSame('ListChecks', HouseholdModule::Tasks->icon());

        $config = config('household_modules.modules.tasks');
        $this->assertIsArray($config);
        $this->assertSame('households.modules.tasks_label', $config['label']);
        $this->assertSame('households.modules.tasks_description', $config['description']);
        $this->assertSame('ListChecks', $config['icon']);
        $this->assertSame([], $config['dependencies']);

        foreach (['en-US', 'es-ES'] as $locale) {
            $label = __('households.modules.tasks_label', [], $locale);
            $description = __('households.modules.tasks_description', [], $locale);
            $this->assertNotSame('households.modules.tasks_label', $label);
            $this->assertNotSame('households.modules.tasks_description', $description);
            $this->assertNotSame('', $label);
            $this->assertNotSame('', $description);
        }
    }

    public function test_new_households_receive_the_tasks_module_enabled(): void
    {
        $user = User::factory()->create();
        $household = app(CreateHousehold::class)->execute(
            CreateHouseholdData::fromArray(['name' => 'Casa con tareas']),
            $user,
        );

        $this->assertDatabaseHas('household_modules', [
            'household_id' => $household->id,
            'module' => 'tasks',
            'enabled' => true,
        ]);
        $this->assertSame(count(HouseholdModule::cases()), $household->modules()->count());
        $this->assertTrue($household->fresh()->isModuleEnabled(HouseholdModule::Tasks));
    }

    public function test_household_factory_and_backfill_ensure_tasks_module_exists(): void
    {
        $household = Household::factory()->create();
        $this->assertDatabaseHas('household_modules', [
            'household_id' => $household->id,
            'module' => 'tasks',
            'enabled' => true,
        ]);

        $household->modules()->where('module', 'tasks')->delete();

        $migration = require database_path('migrations/2026_12_26_000005_backfill_household_tasks_module_for_existing_households.php');
        $migration->up();
        $migration->up();

        $this->assertSame(1, $household->modules()->where('module', 'tasks')->count());
        $this->assertDatabaseHas('household_modules', [
            'household_id' => $household->id,
            'module' => 'tasks',
            'enabled' => true,
        ]);

        $household->modules()->where('module', 'tasks')->update(['enabled' => false]);
        $migration->up();
        $this->assertDatabaseHas('household_modules', [
            'household_id' => $household->id,
            'module' => 'tasks',
            'enabled' => false,
        ]);
    }

    public function test_access_profiles_and_capabilities_cover_tasks(): void
    {
        $this->assertSame('write', HouseholdAccessProfile::Admin->permissions()['tasks']);
        $this->assertSame('write', HouseholdAccessProfile::Member->permissions()['tasks']);
        $this->assertSame('read', HouseholdAccessProfile::Buyer->permissions()['tasks']);
        $this->assertSame('read', HouseholdAccessProfile::Reader->permissions()['tasks']);

        $owner = User::factory()->create();
        $household = Household::factory()->create(['created_by' => $owner->id]);
        $admin = HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'user_id' => $owner->id,
            'role' => 'admin',
            'access_profile' => HouseholdAccessProfile::Admin,
        ]);
        $reader = HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'access_profile' => HouseholdAccessProfile::Reader,
        ]);

        $this->assertSame(
            ['read' => true, 'write' => false],
            app(HouseholdAccess::class)->capabilities($reader->user, $household)['tasks'],
        );
        $this->assertSame(
            ['read' => true, 'write' => true],
            app(HouseholdAccess::class)->capabilities($admin->user, $household)['tasks'],
        );
    }

    public function test_tasks_routes_follow_read_write_access_and_module_gate(): void
    {
        Route::middleware(['web', 'permission:households.tasks.index'])
            ->get('/households/{household}/__tasks_probe', static fn (): string => 'ok')
            ->name('households.tasks.index');

        Route::middleware(['web', 'permission:households.tasks.store'])
            ->post('/households/{household}/__tasks_probe_items', static fn (): string => 'ok')
            ->name('households.tasks.store');

        [$household, $owner] = $this->householdWithAdmin();
        $reader = HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'access_profile' => HouseholdAccessProfile::Reader,
        ]);
        $buyer = HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'access_profile' => HouseholdAccessProfile::Buyer,
        ]);
        $writer = HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'access_profile' => HouseholdAccessProfile::Member,
        ]);

        $this->actingAs($owner->user)->get("/households/{$household->id}/__tasks_probe")->assertOk();
        $this->actingAs($owner->user)->post("/households/{$household->id}/__tasks_probe_items")->assertOk();

        $this->actingAs($reader->user)->get("/households/{$household->id}/__tasks_probe")->assertOk();
        $this->actingAs($reader->user)->post("/households/{$household->id}/__tasks_probe_items")->assertForbidden();

        $this->actingAs($buyer->user)->get("/households/{$household->id}/__tasks_probe")->assertOk();
        $this->actingAs($buyer->user)->post("/households/{$household->id}/__tasks_probe_items")->assertForbidden();

        $this->actingAs($writer->user)->get("/households/{$household->id}/__tasks_probe")->assertOk();
        $this->actingAs($writer->user)->post("/households/{$household->id}/__tasks_probe_items")->assertOk();

        $household->modules()->where('module', 'tasks')->update(['enabled' => false]);
        app(HouseholdAccess::class)->forget($reader->user_id);
        $this->actingAs($reader->user)->get("/households/{$household->id}/__tasks_probe")->assertForbidden();

        Route::middleware(['web', 'module:tasks'])
            ->get('/households/{household}/__tasks_module_gate', static fn (): string => 'ok')
            ->name('households.tasks.__module_gate');

        $this->actingAs($owner->user)->get("/households/{$household->id}/__tasks_module_gate")->assertNotFound();
        $household->modules()->where('module', 'tasks')->update(['enabled' => true]);
        $this->actingAs($owner->user)->get("/households/{$household->id}/__tasks_module_gate")->assertOk();
    }

    public function test_member_permission_validation_accepts_the_tasks_area(): void
    {
        $valid = Validator::make(
            ['module_access' => ['tasks' => 'write']],
            UpdateHouseholdMemberPermissionsRequest::accessRules(),
        );
        $this->assertFalse($valid->fails());

        $invalid = Validator::make(
            ['module_access' => ['not_a_module' => 'write']],
            UpdateHouseholdMemberPermissionsRequest::accessRules(),
        );
        $this->assertTrue($invalid->fails());
    }

    /** @return array{0: Household, 1: HouseholdMember} */
    private function householdWithAdmin(): array
    {
        $owner = User::factory()->create();
        $household = Household::factory()->create(['created_by' => $owner->id]);
        $admin = HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'user_id' => $owner->id,
            'role' => 'admin',
            'access_profile' => HouseholdAccessProfile::Admin,
        ]);

        return [$household, $admin];
    }
}
