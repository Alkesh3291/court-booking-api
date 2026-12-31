<?php

namespace App\Http\Resources;


use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaginatedResponse
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public static function make(LengthAwarePaginator $page, string $resource, Request $request): JsonResponse
    {
        return response()->json([
            'data' => $resource::collection(
                $page->items()
            )->resolve($request),

            'meta' => [
                'currentPage' => $page->currentPage(),
                'perPage' => $page->perPage(),
                'lastPage' => $page->lastPage(),
                'total' => $page->total(),
            ],
        ]);
    }
}
