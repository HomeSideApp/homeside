<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Http\Controllers\Api\V1\Inventory\Concerns\InteractsWithInventoryApi;
use App\Http\Controllers\Controller;
use App\Models\Household;
use App\Models\InventoryItemUnit;
use App\Services\Inventory\QrCodeGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class UnitController extends Controller
{
    use InteractsWithInventoryApi;

    public function qr(
        Request $request,
        Household $household,
        InventoryItemUnit $unit,
        QrCodeGenerator $qr,
    ): JsonResponse {
        abort_unless($unit->item->household_id === $household->id, 404);

        return response()->json([
            'data' => $this->qrPayload(
                $request,
                'unit',
                $unit->qr_code,
                $qr->itemPayload($unit->qr_code),
                route('api.v1.households.inventory.units.qr', [
                    'household' => $household,
                    'unit' => $unit,
                ]),
            ),
        ]);
    }
}
