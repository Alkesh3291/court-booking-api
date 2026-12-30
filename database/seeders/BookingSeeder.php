<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Slot;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class BookingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $customerOne = User::query()->where('email', 'customer1@example.com')->firstOrFail();
        $customerTwo = User::query()->where('email', 'customer2@example.com')->firstOrFail();

        $slots = Slot::query()->where('start_time', '>', CarbonImmutable::now('UTC'))->orderBy('id')->limit(3)->get();

        if($slots->count() < 3) {
           throw new RuntimeException('At least 3 future slots are required to seed booking.');
        }

        Booking::create([
            'user_id' => $customerOne->id,
            'slot_id' => $slots[0]->id,
            'status' => BookingStatus::CONFIRMED,
            'cancelled_at' => null,
        ]);

        Booking::create([
            'user_id' => $customerTwo->id,
            'slot_id' => $slots[1]->id,
            'status' => BookingStatus::CONFIRMED,
            'cancelled_at' => null,
        ]);

        Booking::create([
            'user_id' => $customerOne->id,
            'slot_id' => $slots[2]->id,
            'status' => BookingStatus::CANCELLED,
            'cancelled_at' => CarbonImmutable::now('UTC'),
        ]);

    }
}
