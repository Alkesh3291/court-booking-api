<?php

namespace Tests;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Slot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (! app()->environment('testing') || app()->configurationIsCached()
            || config('database.default') !== 'mysql'
            || config('database.connections.mysql.host') !== '127.0.0.1'
            || DB::selectOne('SELECT DATABASE() AS db')->db !== 'court_booking_api_test') {
            throw new \RuntimeException('Refusing to refresh anything except local court_booking_api_test in testing mode.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2030-01-05 12:00:00', 'UTC'));
    }

    protected function customer(): User
    {
        return User::factory()->create();
    }

    protected function signIn(?User $user = null): User
    {
        $user ??= $this->customer();
        Sanctum::actingAs($user);

        return $user;
    }

    protected function slot(int $seconds = 86400, ?Court $court = null): Slot
    {
        $court ??= Court::create(['name' => 'Court '.fake()->unique()->uuid()]);
        $start = now('UTC')->toImmutable()->addSeconds($seconds);

        return $court->slots()->create(['start_time' => $start, 'end_time' => $start->addHour()]);
    }

    protected function booking(User $owner, ?Slot $slot = null, bool $cancelled = false): Booking
    {
        return $owner->bookings()->create([
            'slot_id' => ($slot ?? $this->slot())->id,
            'status' => $cancelled ? 'cancelled' : 'confirmed',
            'cancelled_at' => $cancelled ? now('UTC') : null,
        ]);
    }
}
