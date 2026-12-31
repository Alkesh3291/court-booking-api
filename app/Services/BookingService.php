<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\BookingConflictException;
use App\Models\Booking;
use App\Models\Slot;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class BookingService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function createBooking(User $user, int $slotId): Booking
    {
        try{
            return DB::transaction(function () use ($user, $slotId) {

                $slot = Slot::query()->lockForUpdate()->find($slotId);

                if (!$slot) {
                    abort(response()->json([
                        'message' => 'Slot not found',
                    ], 404));
                }

                if($slot->start_time->lessThanOrEqualTo(now('UTC'))){
                    throw new BookingConflictException('This slot is no longer available for booking.');
                }

                $duplicateBooking = $slot->bookings()->where('user_id', $user->id)->lockForUpdate()->first(['id']);

                if($duplicateBooking) {
                    throw new BookingConflictException('You have already booked this slot.');
                }

                $confirmedBooking = $slot->confirmedBooking()->lockForUpdate()->first(['id']);

                if ($confirmedBooking) {
                    throw new BookingConflictException('This slot is already booked.');
                }

                return $user->bookings()->create([
                    'slot_id' => $slot->id,
                    'status' => BookingStatus::CONFIRMED,
                ]);

            }, 3);

        } catch (UniqueConstraintViolationException $e) {
            $detail = $e->errorInfo[2] ?? '';

            if (!str_contains($detail, 'bookings_confirmed_slot_unique') &&
                !str_contains($detail, 'bookings.confirmed_slot_id') &&
                !str_contains($detail, 'bookings_user_slot_unique')
            ){
                throw $e;
            }

            throw new BookingConflictException('This slot cannot be booked.');
        }
    }

    public function getUserBookings(User $user, array $filters): LengthAwarePaginator
    {
        return $user->bookings()->with('slot.court')->orderByDesc('id')->paginate(
            (int) ($filters['perPage'] ?? 15),
            ['*'],
            'page',
            (int) ($filters['page'] ?? 1)
        );
    }

    public function cancelBooking(User $user, int $bookingId): Booking
    {
        $slotId = $user->bookings()->whereKey($bookingId)->value('slot_id');

        if ($slotId === null) {
            abort(response()->json([
                'message' => 'Booking not found',
            ], 404));
        }

        return DB::transaction(function () use ($user, $bookingId, $slotId) {

            $slot = Slot::query()->lockForUpdate()->findOrFail($slotId);

            $booking = $user->bookings()->where('slot_id', $slotId)->lockForUpdate()->find($bookingId);

            if (!$booking) {
                abort(response()->json([
                    'message' => 'Booking not found',
                ], 404));
            }

            if ($booking->status !== BookingStatus::CONFIRMED) {
                throw new BookingConflictException('Only confirmed bookings can be cancelled.');
            }

            $now = CarbonImmutable::now('UTC');

            if ($slot->start_time->lessThanOrEqualTo($now->addHours(2))) {
                throw new BookingConflictException('Cancellation requires more than 2 hours notice.');
            }

            $booking->update([
                'status' => BookingStatus::CANCELLED,
                'cancelled_at' => $now,
            ]);

            return $booking;

        }, 3);

    }
}
