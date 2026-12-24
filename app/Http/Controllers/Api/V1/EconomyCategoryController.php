<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Economy\ListCategoryOptions;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Economy category catalogue endpoint.
 */
final class EconomyCategoryController extends Controller
{
    public function index(ListCategoryOptions $categories): JsonResponse
    {
        return response()->json(['data' => $categories->execute()]);
    }
}
