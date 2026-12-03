<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkoutSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'training_plan_id' => $this->training_plan_id,
            'training_day_id' => $this->training_day_id,
            'plan_name' => $this->plan_name,
            'day_name' => $this->day_name,
            'started_at' => $this->started_at->toISOString(),
            'ended_at' => $this->ended_at?->toISOString(),
            'status' => $this->status,
            'notes' => $this->notes,
            'workout_exercises' => WorkoutExerciseResource::collection($this->whenLoaded('workoutExercises')),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
}
