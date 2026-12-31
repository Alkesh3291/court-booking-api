<?php

namespace App\Services;

use App\Models\Slot;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SlotService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function getAvailableSlots(array $filters): LengthAwarePaginator
    {
        $query = Slot::query()->with('court:id,name')->where('start_time', '>', now('UTC'))->whereDoesntHave('confirmedBooking');

        if (isset($filters['courtId'])) {
            $query->where('court_id', $filters['courtId']);
        }

        if (isset($filters['date'])) {
            $start = CarbonImmutable::parse($filters['date'], 'UTC')->startOfDay();

            $query->where('start_time', '>=', $start)
                ->where('start_time', '<', $start->addDay());
        }

        return $query->orderBy('start_time')
            ->orderBy('id')
            ->paginate(
                (int) ($filters['perPage'] ?? 15),
                ['*'],
                'page',
                (int) ($filters['page'] ?? 1)
            );
    }
}
