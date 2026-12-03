<?php

namespace App\Http\Resources;

use App\Domain\Nutrition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NutritionMealSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'consumed_on' => $this->consumed_on->format('Y-m-d'),
            'meal_name' => $request->user()->profile?->imported_meal_names[$this->meal_name] ?? $this->meal_name,
            'original_meal_name' => $this->meal_name,
            'meal_type' => $this->meal_type,
            'source_type' => 'myfitnesspal_csv',
            'nutrition' => Nutrition::scale($this->resource->only(array_keys(Nutrition::FIELDS))),
            'notes' => $this->notes,
        ];
    }
}
