<?php

namespace Tests\Feature;

use Tests\ApiTestCase;

class AvailableSlotsTest extends ApiTestCase
{
    public function test_future_only(): void
    {
        $this->slot(0);
        $slot = $this->slot(1);
        $this->getJson('/api/slots')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $slot->id);
    }

    public function test_past_slots_are_excluded(): void
    {
        $this->slot(-1);
        $this->getJson('/api/slots')->assertJsonCount(0, 'data');
    }

    public function test_confirmed_slots_are_excluded(): void
    {
        $this->booking($this->customer());
        $this->getJson('/api/slots')->assertJsonCount(0, 'data');
    }
    public function test_cancelled_slots_are_visible(): void
    {
        $slot = $this->slot();
        $this->booking($this->customer(), $slot, true);
        $this->getJson('/api/slots')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $slot->id);
    }

    public function test_court_filter(): void
    {
        $this->slot();
        $slot = $this->slot();
        $this->getJson('/api/slots?courtId=' . $slot->court_id)->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $slot->id);
    }

    public function test_utc_date_filter_includes_midnight_and_excludes_next_day(): void
    {
        $this->slot(43199);
        $slot = $this->slot(43200);
        $this->slot(129600);
        $this->getJson('/api/slots?date=2030-01-06')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $slot->id);
    }
    public function test_combined_filters(): void
    {
        $slot = $this->slot();
        $this->slot(172800, $slot->court);
        $this->slot();
        $this->getJson('/api/slots?date=2030-01-06&courtId=' . $slot->court_id)->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $slot->id);
    }

    public function test_pagination_and_invalid_filters(): void
    {
        $this->slot();
        $slot = $this->slot();
        $this->getJson('/api/slots?page=2&perPage=1')->assertJsonPath('meta.currentPage', 2)->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $slot->id);
        $this->getJson('/api/slots?page=0&perPage=101&date=bad&courtId=-1')->assertUnprocessable()
            ->assertJsonValidationErrors(['page', 'perPage', 'courtId', 'date']);
    }

    public function test_camel_case_keys(): void
    {
        $this->slot();
        $r = $this->getJson('/api/slots')->assertOk();
        $this->assertEqualsCanonicalizing(['id', 'courtId', 'courtName', 'startTime', 'endTime'], array_keys($r->json('data.0')));
        $this->assertEqualsCanonicalizing(['currentPage', 'perPage', 'lastPage', 'total'], array_keys($r->json('meta')));
    }

    public function test_iso_utc_timestamps(): void
    {
        $this->slot();
        $this->getJson('/api/slots')->assertJsonPath('data.0.startTime', '2030-01-06T12:00:00+00:00')
            ->assertJsonPath('data.0.endTime', '2030-01-06T13:00:00+00:00');
    }
}
