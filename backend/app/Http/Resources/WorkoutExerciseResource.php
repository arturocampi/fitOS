<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkoutExerciseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'exercise_id' => $this->exercise_id,
            'position' => $this->position,
            'name' => $this->name,
            'primary_muscle_group' => $this->primary_muscle_group,
            'equipment' => $this->equipment,
            'instructions' => $this->instructions,
            'planned_sets' => $this->planned_sets,
            'planned_reps_min' => $this->planned_reps_min,
            'planned_reps_max' => $this->planned_reps_max,
            'planned_load_kg' => $this->planned_load_kg,
            'planned_effort_type' => $this->planned_effort_type,
            'planned_effort' => $this->planned_effort,
            'planned_rest_seconds' => $this->planned_rest_seconds,
            'notes' => $this->notes,
            'sets' => WorkoutSetResource::collection($this->whenLoaded('sets')),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
}
