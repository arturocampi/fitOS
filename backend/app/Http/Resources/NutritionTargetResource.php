<?php

namespace App\Http\Resources;

use App\Domain\Nutrition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NutritionTargetResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'starts_on' => $this->starts_on->format('Y-m-d'),
            'ends_on' => $this->ends_on?->format('Y-m-d'),
            'targets' => collect(array_keys(Nutrition::FIELDS))->mapWithKeys(
                fn ($field) => [$field => $this->{$field} === null ? null : (float) $this->{$field}]
            )->all(),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
        ];
    }
}
