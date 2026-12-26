<?php

namespace Tests\Feature\Inventory;

use App\Enums\HouseholdAccessProfile;
use App\Models\InventoryLocation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

class InventoryLocationPhotoAndTagsTest extends InventoryWebTestCase
{
    public function test_location_form_persists_tags_and_photo_and_exposes_resource_fields(): void
    {
        Storage::fake('local');
        [$household, $user, , $root] = $this->makeAdminHousehold();

        $response = $this->actingAs($user)->post(route('households.inventory.locations.store', $household), [
            'parent_id' => $root->id,
            'name' => 'Taller',
            'type' => 'room',
            'tags' => ['  herramientas ', 'taller', 'herramientas', ''],
            'photo' => UploadedFile::fake()->image('taller.jpg', 1600, 1200),
        ]);

        $location = InventoryLocation::query()
            ->where('household_id', $household->id)
            ->where('name', 'Taller')
            ->firstOrFail();

        $response->assertRedirect(route('households.inventory.locations.show', [$household, $location]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.location_created')]);

        $this->assertSame(['herramientas', 'taller'], $location->tags);
        $this->assertNotNull($location->photo_path);
        $this->assertStringStartsWith('inventory/'.$household->id.'/locations/'.$location->id.'/', (string) $location->photo_path);
        $this->assertStringEndsWith('.webp', (string) $location->photo_path);
        Storage::disk('local')->assertExists((string) $location->photo_path);
        $this->assertDatabaseHas('inventory_activity_log', [
            'type' => 'location.photo_updated',
            'subject_id' => $location->id,
        ]);

        $photoUrl = route('households.inventory.locations.photo.show', [$household, $location]);
        $this->actingAs($user)->get(route('households.inventory.locations.show', [$household, $location]))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('location.tags', ['herramientas', 'taller'])
                ->where('location.photo_url', $photoUrl)
                ->where('location.has_photo', true)
            );

        $this->actingAs($user)->get($photoUrl)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');

        $oldPath = (string) $location->photo_path;
        $this->actingAs($user)->put(route('households.inventory.locations.update', [$household, $location]), [
            'name' => 'Taller 2',
            'type' => 'room',
            'tags' => ['nuevo'],
            'photo' => UploadedFile::fake()->image('nuevo.png', 800, 600),
        ])->assertRedirect(route('households.inventory.locations.show', [$household, $location]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.location_updated')]);

        $location->refresh();
        $this->assertSame(['nuevo'], $location->tags);
        $this->assertNotSame($oldPath, $location->photo_path);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists((string) $location->photo_path);

        $currentPath = (string) $location->photo_path;
        $this->actingAs($user)->put(route('households.inventory.locations.update', [$household, $location]), [
            'name' => 'Taller 2',
            'type' => 'room',
            'remove_photo' => true,
        ])->assertRedirect(route('households.inventory.locations.show', [$household, $location]));

        $location->refresh();
        $this->assertNull($location->photo_path);
        $this->assertSame([], $location->tags);
        Storage::disk('local')->assertMissing($currentPath);
        $this->assertDatabaseHas('inventory_activity_log', [
            'type' => 'location.photo_removed',
            'subject_id' => $location->id,
        ]);

        $this->actingAs($user)->get(route('households.inventory.locations.show', [$household, $location]))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('location.photo_url', null)
                ->where('location.has_photo', false)
            );
    }

    public function test_standalone_photo_endpoints_validation_and_access(): void
    {
        Storage::fake('local');
        [$household, $user, , $root] = $this->makeAdminHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Sala');

        $this->actingAs($user)->post(route('households.inventory.locations.photo.store', [$household, $room]), [
            'photo' => UploadedFile::fake()->image('sala.jpg', 1200, 900),
        ])->assertRedirect(route('households.inventory.locations.show', [$household, $room]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.location_photo_updated')]);

        $room->refresh();
        $this->assertNotNull($room->photo_path);
        $path = (string) $room->photo_path;
        Storage::disk('local')->assertExists($path);

        $reader = $this->addMember($household, HouseholdAccessProfile::Reader);
        $this->actingAs($reader)->get(route('households.inventory.locations.photo.show', [$household, $room]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');
        $this->actingAs($reader)->post(route('households.inventory.locations.photo.store', [$household, $room]), [
            'photo' => UploadedFile::fake()->image('sala2.jpg', 400, 300),
        ])->assertForbidden();
        $this->actingAs($reader)->delete(route('households.inventory.locations.photo.destroy', [$household, $room]))
            ->assertForbidden();

        $this->actingAs($user)->post(route('households.inventory.locations.photo.store', [$household, $room]), [
            'photo' => UploadedFile::fake()->create('documento.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('photo');

        $this->actingAs($user)->put(route('households.inventory.locations.update', [$household, $room]), [
            'name' => 'Sala',
            'type' => 'room',
            'tags' => [str_repeat('a', 41)],
        ])->assertSessionHasErrors('tags.0');

        $this->actingAs($user)->delete(route('households.inventory.locations.photo.destroy', [$household, $room]))
            ->assertRedirect(route('households.inventory.locations.show', [$household, $room]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.location_photo_removed')]);

        $room->refresh();
        $this->assertNull($room->photo_path);
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseHas('inventory_activity_log', [
            'type' => 'location.photo_removed',
            'subject_id' => $room->id,
        ]);
    }
}
