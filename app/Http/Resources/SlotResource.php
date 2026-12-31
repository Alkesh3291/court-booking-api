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
            'court_id' => $this->court_id,
            'court_name' => $this->court->name,
            'start_time' => $this->start_time->utc()->toIso8601String(),
            'end_time' => $this->end_time->utc()->toIso8601String(),
        ];
    }
}
