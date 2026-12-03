<?php

namespace App\Http\Resources;

use App\Domain\Nutrition;
use App\Services\NutritionDiaryService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FoodIntakeItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $service = app(NutritionDiaryService::class);
        $snapshot = $service->snapshotValues($this->resource);

        return [
            'id' => $this->id,
            'food_id' => $this->food_id,
            'position' => $this->position,
            'name' => $this->name_snapshot,
            'brand' => $this->brand_snapshot,
            'grams' => (float) $this->grams,
            'nutrition_per_100g_snapshot' => Nutrition::scale($snapshot),
            'nutrition' => $service->itemNutrition($this->resource),
            'data_complete' => ! in_array(null, $snapshot, true),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
}
