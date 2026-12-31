<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListBookingsRequest;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Http\Resources\PaginatedResponse;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookingService)
    {
        //
    }

    public function store(StoreBookingRequest $request): JsonResponse
    {
        $booking = $this->bookingService->createBooking($request->user(), (int) $request->validated('slotId'));

        $booking->load('slot.court');

        return response()->json([
            'message' => 'Booking created successfully',
            'data' => new BookingResource($booking),
        ], 201);
    }

    public function index(ListBookingsRequest $request): JsonResponse
    {
        $page = $this->bookingService->getUserBookings($request->user(), $request->validated());

        return PaginatedResponse::make($page, BookingResource::class, $request);
    }

    public function cancel(Request $request, int $bookingId): JsonResponse
    {
        $booking = $this->bookingService->cancelBooking($request->user(), $bookingId);

        $booking->load('slot.court');

        return response()->json([
            'message' => 'Booking cancelled successfully',
            'data' => new BookingResource($booking),
        ], 200);
    }
}
