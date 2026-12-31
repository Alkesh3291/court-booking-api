<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\ApiTestCase;

class BookingHistoryTest extends ApiTestCase
{
    public function test_own_bookings_only(): void
    {
        $user = $this->signIn();
        $row = $this->booking($user);
        $this->booking($this->customer());
        $this->getJson('/api/bookings')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $row->id);
    }

    public function test_cannot_override_owner(): void
    {
        $this->signIn();
        $other = $this->customer();
        $this->booking($other);
        $this->getJson('/api/bookings?userId='.$other->id)->assertJsonCount(0, 'data')->assertJsonPath('meta.total', 0);
    }

    public function test_includes_slot_details(): void
    {
        $slot = $this->slot();
        $this->booking($this->signIn(), $slot);
        $this->getJson('/api/bookings')->assertJsonPath('data.0.courtName', $slot->court->name)
            ->assertJsonPath('data.0.slotId', $slot->id)->assertJsonPath('data.0.status', 'confirmed')
            ->assertJsonPath('data.0.startTime', $slot->start_time->toIso8601String())
            ->assertJsonPath('data.0.endTime', $slot->end_time->toIso8601String());
    }

    public function test_includes_cancelled(): void
    {
        $this->booking($this->signIn(), null, true);
        $this->getJson('/api/bookings')->assertJsonPath('data.0.status', 'cancelled')
            ->assertJsonPath('data.0.cancelledAt', now('UTC')->toIso8601String());
    }

    public function test_history_pagination(): void
    {
        $user = $this->signIn();
        $old = $this->booking($user);
        $this->booking($user);
        $this->getJson('/api/bookings?page=2&perPage=1')->assertJsonPath('data.0.id', $old->id)
            ->assertJsonPath('meta.currentPage', 2)->assertJsonPath('meta.lastPage', 2);
        $this->getJson('/api/bookings?perPage=101')->assertUnprocessable();
    }

    public function test_fifty_bookings_use_four_queries(): void
    {
        $owner = $this->signIn();
        for ($i = 0; $i < 50; $i++) {
            $this->booking($owner);
        }
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $this->getJson('/api/bookings?perPage=50')->assertOk()->assertJsonCount(50, 'data');
            $this->assertCount(4, DB::getQueryLog(), 'Expected count, bookings, slots and courts.');
        } finally {
            DB::disableQueryLog();
        }
    }
}
