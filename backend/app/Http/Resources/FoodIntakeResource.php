<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FoodIntakeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $timezone = $request->user()->profile?->timezone ?? 'Europe/Madrid';

        return [
            'id' => $this->id,
            'meal_template_id' => $this->meal_template_id,
            'consumed_at' => $this->consumed_at->toISOString(),
            'consumed_date' => $this->consumed_at->setTimezone($timezone)->format('Y-m-d'),
            'meal_type' => $this->meal_type,
            'name' => $this->name,
            'notes' => $this->notes,
            'items' => FoodIntakeItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
}
