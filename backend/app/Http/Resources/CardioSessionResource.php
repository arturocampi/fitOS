<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CardioSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'client_request_id' => $this->client_request_id, 'activity_type' => $this->activity_type,
            'started_at' => $this->started_at->toISOString(), 'duration_seconds' => $this->duration_seconds,
            'distance_km' => $this->distance_km, 'average_heart_rate' => $this->average_heart_rate,
            'maximum_heart_rate' => $this->maximum_heart_rate, 'source_type' => $this->source_type, 'notes' => $this->notes,
        ];
    }
}
