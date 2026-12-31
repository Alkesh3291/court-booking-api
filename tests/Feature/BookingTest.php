<?php

namespace Tests\Feature;

use Illuminate\Database\UniqueConstraintViolationException;
use Tests\ApiTestCase;

class BookingTest extends ApiTestCase
{
    public function test_customer_can_book_available_slot(): void
    {
        $owner = $this->signIn();
        $slot = $this->slot();
        $this->postJson('/api/bookings', ['slotId' => $slot->id, 'userId' => 999])->assertCreated()->assertJsonPath('data.status', 'confirmed');
        $this->assertDatabaseHas('bookings', ['user_id' => $owner->id, 'slot_id' => $slot->id, 'confirmed_slot_id' => $slot->id]);
    }

    public function test_missing_slot(): void
    {
        $this->signIn();
        $this->postJson('/api/bookings', ['slotId' => 999])->assertNotFound();
        $this->postJson('/api/bookings', [])->assertUnprocessable()->assertJsonValidationErrors('slotId');
    }

    public function test_past_slot(): void
    {
        $this->signIn();
        $slot = $this->slot(-1);
        $this->postJson('/api/bookings', ['slotId' => $slot->id])->assertConflict();
    }

    public function test_occupied_slot(): void
    {
        $this->signIn();
        $slot = $this->slot();
        $this->booking($this->customer(), $slot);
        $this->postJson('/api/bookings', ['slotId' => $slot->id])->assertConflict();
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_duplicate_booking(): void
    {
        $this->signIn();
        $slot = $this->slot();
        $this->postJson('/api/bookings', ['slotId' => $slot->id])->assertCreated();
        $this->postJson('/api/bookings', ['slotId' => $slot->id])->assertConflict();
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_guest_cannot_book(): void
    {
        $slot = $this->slot();
        $this->postJson('/api/bookings', ['slotId' => $slot->id])->assertUnauthorized();
    }

    public function test_database_rejects_second_confirmation_without_service(): void
    {
        $slot = $this->slot();
        $this->booking($this->customer(), $slot);
        try {
            $this->booking($this->customer(), $slot);
            $this->fail('Two confirmations were accepted.');
        } catch (UniqueConstraintViolationException $e) {
            $this->assertSame(1062, $e->errorInfo[1]);
            $this->assertStringContainsString('bookings_confirmed_slot_unique', $e->errorInfo[2]);
        }
        $this->assertDatabaseCount('bookings', 1);
    }
}
