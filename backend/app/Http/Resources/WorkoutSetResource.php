<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkoutSetResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'position' => $this->position,
            'set_type' => $this->set_type,
            'load_kg' => $this->load_kg,
            'repetitions' => $this->repetitions,
            'effort_type' => $this->effort_type,
            'effort_value' => $this->effort_value,
            'rest_seconds' => $this->rest_seconds,
            'is_completed' => $this->is_completed,
            'notes' => $this->notes,
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
}
