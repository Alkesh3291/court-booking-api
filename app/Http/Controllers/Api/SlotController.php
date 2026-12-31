<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListSlotsRequest;
use App\Http\Resources\PaginatedResponse;
use App\Http\Resources\SlotResource;
use App\Services\SlotService;
use Illuminate\Http\JsonResponse;

class SlotController extends Controller
{
    public function __construct(private readonly SlotService $slotService)
    {
        //
    }

    public function index(ListSlotsRequest $request): JsonResponse
    {
        $page = $this->slotService->getAvailableSlots($request->validated());

        return PaginatedResponse::make($page, SlotResource::class, $request);
    }
}
