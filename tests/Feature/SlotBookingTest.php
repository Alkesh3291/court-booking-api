<?php

namespace Tests\Feature;

use Tests\ApiTestCase;

class SlotBookingTest extends ApiTestCase
{
    public function test_allowed_with_two_hours_and_one_second(): void
    {
        $row = $this->booking($this->signIn(), $this->slot(7201));
        $this->postJson("/api/bookings/$row->id/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->assertDatabaseHas('bookings', ['id' => $row->id, 'confirmed_slot_id' => null, 'status' => 'cancelled']);
    }

    public function test_rejects_exactly_two_hours(): void
    {
        $row = $this->booking($this->signIn(), $this->slot(7200));
        $this->postJson("/api/bookings/$row->id/cancel")->assertConflict();
        $this->assertDatabaseHas('bookings', ['id' => $row->id, 'status' => 'confirmed', 'cancelled_at' => null]);
    }

    public function test_rejects_one_second_under_two_hours(): void
    {
        $row = $this->booking($this->signIn(), $this->slot(7199));
        $this->postJson("/api/bookings/$row->id/cancel")->assertConflict();
        $this->assertDatabaseHas('bookings', ['id' => $row->id, 'status' => 'confirmed', 'cancelled_at' => null]);
    }

    public function test_rejects_already_started(): void
    {
        $row = $this->booking($this->signIn(), $this->slot(-1));
        $this->postJson("/api/bookings/$row->id/cancel")->assertConflict();
        $this->assertDatabaseHas('bookings', ['id' => $row->id, 'status' => 'confirmed', 'cancelled_at' => null]);
    }

    public function test_foreign_booking_is_hidden(): void
    {
        $row = $this->booking($this->customer());
        $this->signIn();
        $this->postJson("/api/bookings/$row->id/cancel")->assertNotFound()->assertExactJson(['message' => 'Resource not found.']);
        $this->assertDatabaseHas('bookings', ['id' => $row->id, 'status' => 'confirmed']);
    }

    public function test_missing_booking(): void
    {
        $this->signIn();
        $this->postJson('/api/bookings/999/cancel')->assertNotFound()->assertExactJson(['message' => 'Resource not found.']);
    }

    public function test_retry_preserves_timestamp_after_cutoff(): void
    {
        $row = $this->booking($this->signIn(), $this->slot(7201));
        $first = $this->postJson("/api/bookings/$row->id/cancel")->assertOk()->assertJsonPath('data.cancelledAt', now('UTC')->toIso8601String());
        $this->travel(5)->seconds();
        $this->postJson("/api/bookings/$row->id/cancel")->assertOk()->assertExactJson($first->json());
        $this->assertSame($first->json('data.cancelledAt'), $row->fresh()->cancelled_at->toIso8601String());
    }

    public function test_released_slot_is_available(): void
    {
        $row = $this->booking($this->signIn());
        $this->postJson("/api/bookings/$row->id/cancel")->assertOk();
        $this->getJson('/api/slots')->assertJsonPath('data.0.id', $row->slot_id);
    }

    public function test_another_customer_can_book_released_slot(): void
    {
        $row = $this->booking($this->signIn());
        $this->postJson("/api/bookings/$row->id/cancel")->assertOk();
        $user = $this->signIn();
        $this->postJson('/api/bookings', ['slotId' => $row->slot_id])->assertCreated();
        $this->assertDatabaseHas('bookings', ['user_id' => $user->id, 'confirmed_slot_id' => $row->slot_id]);
    }

    public function test_original_customer_cannot_rebook(): void
    {
        $row = $this->booking($this->signIn());
        $this->postJson("/api/bookings/$row->id/cancel")->assertOk();
        $this->postJson('/api/bookings', ['slotId' => $row->slot_id])->assertConflict();
    }
}
