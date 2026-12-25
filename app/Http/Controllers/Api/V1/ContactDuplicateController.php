<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Contacts\FindContactDuplicates;
use App\Actions\Contacts\MergeContacts;
use App\Http\Controllers\Controller;
use App\Http\Requests\MergeContactDuplicatesRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Duplicate contact groups and merge, reusing the actions the web page uses.
 */
final class ContactDuplicateController extends Controller
{
    public function index(Request $request, FindContactDuplicates $duplicates): JsonResponse
    {
        return response()->json([
            'data' => $duplicates->execute($this->authenticatedUser($request)),
        ]);
    }

    public function store(MergeContactDuplicatesRequest $request, MergeContacts $merge): Response
    {
        $merge->execute($this->authenticatedUser($request), $request->validated()['groups']);

        return response()->noContent();
    }
}
