<?php

namespace App\Http\Resources;

use App\Domain\Nutrition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FoodResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $declared = $this->energy_kcal === null ? null : (float) $this->energy_kcal;
        $estimated = Nutrition::estimatedEnergy($this->resource);
        if ($this->resource->relationLoaded('servings')) {
            foreach ($this->resource->servings as $serving) {
                $serving->setRelation('food', $this->resource);
            }
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'brand' => $this->brand,
            'nutrition_per_100g' => Nutrition::values($this->resource),
            'data_complete' => Nutrition::isComplete($this->resource),
            'energy_comparison' => [
                'declared_kcal' => $declared,
                'estimated_from_macros_kcal' => $estimated,
                'difference_kcal' => $declared === null || $estimated === null
                    ? null
                    : round($declared - $estimated, 2),
                'formula' => Nutrition::ENERGY_FORMULA,
                'kind' => 'estimated',
            ],
            'servings' => FoodServingResource::collection($this->whenLoaded('servings')),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
}
