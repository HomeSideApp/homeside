<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CryptoAsset;
use Illuminate\Http\JsonResponse;

/**
 * Active crypto asset catalogue for crypto account creation.
 */
final class CryptoAssetController extends Controller
{
    public function index(): JsonResponse
    {
        $assets = CryptoAsset::query()
            ->active()
            ->orderBy('symbol')
            ->get()
            ->map(fn (CryptoAsset $asset): array => [
                'id' => $asset->id,
                'symbol' => $asset->symbol,
                'name' => $asset->name,
                'decimal_places' => $asset->decimal_places,
            ])
            ->all();

        return response()->json(['data' => $assets]);
    }
}
