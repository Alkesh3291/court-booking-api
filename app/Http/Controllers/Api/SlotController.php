<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListSlotsRequest;
use Illuminate\Http\JsonResponse;

class SlotController extends Controller
{
    public function index(ListSlotsRequest $request): JsonResponse
    {
        return response()->json([
            'message' => 'List of slots',
        ], 501);
    }
}
