<?php

namespace App\Http\Controllers\Api\V1\Inventory\Concerns;

use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use App\Services\Inventory\QrCodeGenerator;
use Illuminate\Http\Request;

trait InteractsWithInventoryApi
{
    protected function assertHouseholdMatches(Household $household, ?string $householdId): void
    {
        abort_unless($householdId === $household->id, 404, 'Resource not found.');
    }

    protected function loadItemDetail(InventoryItem $item): InventoryItem
    {
        return InventoryItem::query()->findOrFail($item->id)->load([
            'category',
            'lots.location',
            'units.location',
            'photos.uploader',
            'loans.contact',
            'incidents.reporter',
            'incidents.economicTransaction',
            'warranties.document',
            'maintenanceTasks.responsibleMember.user',
            'maintenanceLogs.task',
            'maintenanceLogs.completedByUser',
            'maintenanceLogs.economicTransaction',
            'restockRule.defaultShoppingList',
            'itemRelations.relatedItem.category',
            'documents.uploader',
            'activityLogs.actor',
            'ownerMember.user',
        ]);
    }

    protected function loadLoan(InventoryLoan $loan): InventoryLoan
    {
        return $loan->load([
            'contact',
            'creator',
            'item.category',
            'item.lots.location',
            'item.units',
            'item.photos',
            'item.loans',
            'item.incidents',
            'item.warranties',
            'item.maintenanceTasks',
            'item.ownerMember.user',
        ]);
    }

    /**
     * @return array{type: string, code: string, payload: string, url: string, svg_data_uri: string}
     */
    protected function qrPayload(Request $request, string $type, string $code, string $payload, string $url): array
    {
        $validated = $request->validate([
            'size' => ['nullable', 'integer', 'min:64', 'max:1024'],
        ]);
        $size = (int) ($validated['size'] ?? 240);

        return [
            'type' => $type,
            'code' => $code,
            'payload' => $payload,
            'url' => $url,
            'svg_data_uri' => app(QrCodeGenerator::class)->dataUri($payload, $size),
        ];
    }
}
