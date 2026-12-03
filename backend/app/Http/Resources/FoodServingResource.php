<?php

namespace App\Http\Resources;

use App\Domain\Nutrition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FoodServingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $food = $this->food;

        return [
            'id' => $this->id,
            'food_id' => $this->food_id,
            'name' => $this->name,
            'grams' => (float) $this->grams,
            'nutrition' => Nutrition::values($food, (float) $this->grams / 100),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
}
