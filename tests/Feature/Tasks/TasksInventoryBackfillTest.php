<?php

namespace Tests\Feature\Tasks;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TasksInventoryBackfillTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_inventory_maintenance_and_incident_tables_are_retired_after_backfill(): void
    {
        $this->assertFalse(Schema::hasTable('inventory_maintenance_tasks'));
        $this->assertFalse(Schema::hasTable('inventory_maintenance_logs'));
        $this->assertFalse(Schema::hasTable('inventory_incidents'));
        $this->assertTrue(Schema::hasTable('tasks'));
        $this->assertTrue(Schema::hasTable('incidents'));
        $this->assertTrue(Schema::hasTable('inventory_item_photos'));
    }
}
