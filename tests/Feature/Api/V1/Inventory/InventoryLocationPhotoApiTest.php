<?php

namespace Tests\Feature\Api\V1\Inventory;

use App\Models\InventoryLocation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

class InventoryLocationPhotoApiTest extends InventoryApiTestCase
{
    public function test_location_tags_and_photo_lifecycle_via_api(): void
    {
        Storage::fake('local');
        [$household, $user, , $root] = $this->makeAdminInventoryHousehold();
        Sanctum::actingAs($user);

        $created = $this->postJson(route('api.v1.households.inventory.locations.store', $household), [
            'parent_id' => $root->id,
            'name' => 'Taller',
            'type' => 'room',
            'tags' => ['  herramientas ', 'taller', 'herramientas'],
            'photo' => UploadedFile::fake()->image('taller.jpg', 1400, 1000),
        ])->assertCreated()
            ->assertJsonPath('data.tags', ['herramientas', 'taller'])
            ->assertJsonPath('data.has_photo', true);

        $locationId = (string) $created->json('data.id');
        $location = InventoryLocation::query()->findOrFail($locationId);
        $this->assertNotNull($location->photo_path);
        $this->assertStringStartsWith('inventory/'.$household->id.'/locations/'.$location->id.'/', (string) $location->photo_path);
        Storage::disk('local')->assertExists((string) $location->photo_path);

        $photoUrl = route('api.v1.households.inventory.locations.photo.show', [$household, $location]);
        $this->assertSame($photoUrl, $created->json('data.photo_url'));

        $this->get($photoUrl)->assertOk()->assertHeader('Content-Type', 'image/webp');

        $oldPath = (string) $location->photo_path;
        $this->putJson(route('api.v1.households.inventory.locations.update', [$household, $location]), [
            'name' => 'Taller 2',
            'type' => 'room',
            'tags' => ['nuevo'],
            'photo' => UploadedFile::fake()->image('nuevo.png', 600, 400),
        ])->assertOk()
            ->assertJsonPath('data.tags', ['nuevo'])
            ->assertJsonPath('data.has_photo', true);

        $location->refresh();
        $this->assertNotSame($oldPath, $location->photo_path);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists((string) $location->photo_path);
        $this->assertDatabaseHas('inventory_activity_log', [
            'type' => 'location.photo_updated',
            'subject_id' => $location->id,
        ]);

        $currentPath = (string) $location->photo_path;
        $this->putJson(route('api.v1.households.inventory.locations.update', [$household, $location]), [
            'name' => 'Taller 2',
            'type' => 'room',
            'remove_photo' => true,
        ])->assertOk()
            ->assertJsonPath('data.photo_url', null)
            ->assertJsonPath('data.has_photo', false);

        $location->refresh();
        $this->assertNull($location->photo_path);
        Storage::disk('local')->assertMissing($currentPath);
        $this->assertDatabaseHas('inventory_activity_log', [
            'type' => 'location.photo_removed',
            'subject_id' => $location->id,
        ]);
    }

    public function test_standalone_location_photo_endpoints_and_validation(): void
    {
        Storage::fake('local');
        [$household, $user, , $root] = $this->makeAdminInventoryHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Sala');
        Sanctum::actingAs($user);

        $this->postJson(route('api.v1.households.inventory.locations.photo.store', [$household, $room]), [
            'photo' => UploadedFile::fake()->image('sala.jpg', 1000, 800),
        ])->assertOk()
            ->assertJsonPath('data.has_photo', true);

        $room->refresh();
        $path = (string) $room->photo_path;
        $this->assertNotNull($path);
        Storage::disk('local')->assertExists($path);

        $this->get(route('api.v1.households.inventory.locations.photo.show', [$household, $room]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');

        $this->postJson(route('api.v1.households.inventory.locations.photo.store', [$household, $room]), [
            'photo' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'),
        ])->assertStatus(422)->assertJsonValidationErrors('photo');

        $this->putJson(route('api.v1.households.inventory.locations.update', [$household, $room]), [
            'name' => 'Sala',
            'type' => 'room',
            'tags' => [str_repeat('b', 41)],
        ])->assertStatus(422)->assertJsonValidationErrors('tags.0');

        $this->deleteJson(route('api.v1.households.inventory.locations.photo.destroy', [$household, $room]))
            ->assertOk()
            ->assertJsonPath('data.photo_url', null)
            ->assertJsonPath('data.has_photo', false);

        $room->refresh();
        $this->assertNull($room->photo_path);
        Storage::disk('local')->assertMissing($path);

        [$otherHousehold, $otherUser] = $this->makeAdminInventoryHousehold();
        Sanctum::actingAs($otherUser);
        $this->get(route('api.v1.households.inventory.locations.photo.show', [$otherHousehold, $room]))
            ->assertNotFound();
    }
}
