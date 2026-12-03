<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SleepLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'client_request_id' => $this->client_request_id,
            'started_at' => $this->started_at->toISOString(), 'ended_at' => $this->ended_at->toISOString(),
            'duration_seconds' => $this->resource->durationSeconds(), 'quality' => $this->quality,
            'source_type' => $this->source_type, 'notes' => $this->notes,
        ];
    }
}
