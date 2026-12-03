<?php

namespace App\Http\Resources;

use App\Domain\Nutrition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MealTemplateItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'position' => $this->position,
            'grams' => (float) $this->grams,
            'food' => new FoodResource($this->whenLoaded('food')),
            'serving' => $this->serving ? [
                'id' => $this->serving->id,
                'name' => $this->serving->name,
                'grams' => (float) $this->serving->grams,
            ] : null,
            'nutrition' => Nutrition::values($this->food, (float) $this->grams / 100),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
}
