<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Actions\Inventory\ResolveInventoryCode;
use App\Http\Controllers\Api\V1\Inventory\Concerns\InteractsWithInventoryApi;
use App\Http\Controllers\Controller;
use App\Http\Resources\Inventory\InventoryItemDetailResource;
use App\Http\Resources\Inventory\InventoryLocationResource;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Services\Inventory\QrCodeGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ScanController extends Controller
{
    use InteractsWithInventoryApi;

    public function scan(
        Request $request,
        Household $household,
        ResolveInventoryCode $resolver,
        QrCodeGenerator $qr,
    ): JsonResponse {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:255'],
        ]);

        $resolved = $resolver->execute((string) $validated['code'], $household);
        abort_unless($resolved !== null, 404, 'Inventory code not found.');

        if ($resolved instanceof InventoryItem) {
            $this->assertHouseholdMatches($household, $resolved->household_id);

            return response()->json([
                'data' => [
                    'type' => 'item',
                    'id' => $resolved->id,
                    'code' => $resolved->code,
                    'name' => $resolved->name,
                    'qr_payload' => $qr->itemPayload($resolved->code),
                    'item' => (new InventoryItemDetailResource($this->loadItemDetail($resolved)))->resolve($request),
                ],
            ]);
        }

        $this->assertHouseholdMatches($household, $resolved->household_id);

        return response()->json([
            'data' => [
                'type' => 'location',
                'id' => $resolved->id,
                'code' => $resolved->qr_code,
                'name' => $resolved->name,
                'qr_payload' => $qr->locationPayload($resolved->qr_code),
                'location' => (new InventoryLocationResource($resolved))->resolve($request),
            ],
        ]);
    }
}
