<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SlotResource extends JsonResource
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
            'courtId' => $this->court_id,
            'courtName' => $this->court->name,
            'startTime' => $this->start_time->utc()->toIso8601String(),
            'endTime' => $this->end_time->utc()->toIso8601String(),
        ];
    }
}
