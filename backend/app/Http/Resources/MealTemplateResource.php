<?php

namespace App\Http\Resources;

use App\Domain\Nutrition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MealTemplateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $items = $this->resource->relationLoaded('items') ? $this->resource->items : collect();
        $totals = Nutrition::totals($items->map(
            fn ($item) => Nutrition::values($item->food, (float) $item->grams / 100)
        ));

        return [
            'id' => $this->id,
            'name' => $this->name,
            'notes' => $this->notes,
            'nutrition_totals' => $totals['values'],
            'nutrition_completeness' => $totals['completeness'],
            'data_complete' => $totals['data_complete'],
            'items' => MealTemplateItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
}
