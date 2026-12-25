<?php

namespace App\Http\Controllers\Web\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Inventory\Concerns\InteractsWithInventoryWeb;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryItemUnit;
use App\Models\InventoryLocation;
use App\Services\Inventory\QrCodeGenerator;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Serves the server-generated SVG QR labels for items, units, locations and the household inventory.
 */
final class QrController extends Controller
{
    use InteractsWithInventoryWeb;

    public function item(Request $request, Household $household, InventoryItem $item, QrCodeGenerator $qr): Response
    {
        $this->assertItemBelongsToHousehold($household, $item);

        return $this->svgResponse($request, $qr->itemPayload($item->code), $qr);
    }

    public function location(Request $request, Household $household, InventoryLocation $location, QrCodeGenerator $qr): Response
    {
        $this->assertHouseholdOwns($household, $location->household_id);

        return $this->svgResponse($request, $qr->locationPayload($location->qr_code), $qr);
    }

    public function unit(Request $request, Household $household, InventoryItemUnit $unit, QrCodeGenerator $qr): Response
    {
        abort_unless($unit->item->household_id === $household->id, 404);

        return $this->svgResponse($request, $qr->itemPayload($unit->qr_code), $qr);
    }

    public function household(Request $request, Household $household, QrCodeGenerator $qr): Response
    {
        return $this->svgResponse($request, 'homeside://household/'.$household->id.'/inventory', $qr);
    }

    private function svgResponse(Request $request, string $payload, QrCodeGenerator $qr): Response
    {
        $validated = $request->validate([
            'size' => ['nullable', 'integer', 'min:64', 'max:1024'],
        ]);
        $size = (int) ($validated['size'] ?? 240);

        return response($qr->svg($payload, $size), 200, ['Content-Type' => 'image/svg+xml']);
    }
}
