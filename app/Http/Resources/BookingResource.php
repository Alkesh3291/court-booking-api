<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slotId' => $this->slot_id,
            'courtId' => $this->slot->court_id,
            'courtName' => $this->slot->court->name,
            'startTime' => $this->slot->start_time->utc()->toIso8601String(),
            'endTime' => $this->slot->end_time->utc()->toIso8601String(),
            'status' => $this->status->value,
            'cancelledAt' => $this->cancelled_at?->utc()->toIso8601String(),
        ];
    }
}
