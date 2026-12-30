<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListBookingsRequest;
use App\Http\Requests\StoreBookingRequest;
use Illuminate\Http\JsonResponse;

class BookingController extends Controller
{
    public function store(StoreBookingRequest $request): JsonResponse
    {
        return response()->json([
            'message' => 'Booking created successfully',
        ], 501);
    }

    public function index(ListBookingsRequest $request): JsonResponse
    {
        return response()->json([
            'message' => 'List of bookings',
        ], 501);
    }

    public function cancel(int $bookingId): JsonResponse
    {
        return response()->json([
            'message' => 'Booking cancelled successfully',
        ], 501);
    }
}
