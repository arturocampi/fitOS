<?php

namespace App\Domain;

use App\Models\Food;

class Nutrition
{
    public const FIELDS = [
        'energy_kcal' => 2,
        'protein_g' => 3,
        'carbohydrates_g' => 3,
        'fat_g' => 3,
        'fiber_g' => 3,
    ];

    public const ENERGY_FORMULA = '4 × proteína + 4 × carbohidratos + 9 × grasa + 2 × fibra';

    public static function values(Food $food, float $factor = 1): array
    {
        return self::scale(
            collect(array_keys(self::FIELDS))->mapWithKeys(fn ($field) => [$field => $food->{$field}])->all(),
            $factor
        );
    }

    /** @param array<string, mixed> $values */
    public static function scale(array $values, float $factor = 1): array
    {
        $scaled = [];
        foreach (self::FIELDS as $field => $precision) {
            $value = $values[$field] ?? null;
            $scaled[$field] = $value === null ? null : round((float) $value * $factor, $precision);
        }

        return $scaled;
    }

    public static function estimatedEnergy(Food $food): ?float
    {
        foreach (['protein_g', 'carbohydrates_g', 'fat_g', 'fiber_g'] as $field) {
            if ($food->{$field} === null) {
                return null;
            }
        }

        return round(
            ((float) $food->protein_g * 4)
            + ((float) $food->carbohydrates_g * 4)
            + ((float) $food->fat_g * 9)
            + ((float) $food->fiber_g * 2),
            2
        );
    }

    public static function isComplete(Food $food): bool
    {
        foreach (array_keys(self::FIELDS) as $field) {
            if ($food->{$field} === null) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  iterable<array<string, float|null>>  $rows
     * @return array{values: array<string, float|null>, completeness: array<string, bool>, data_complete: bool}
     */
    public static function totals(iterable $rows): array
    {
        $rows = collect($rows)->values();
        $values = [];
        $completeness = [];

        foreach (self::FIELDS as $field => $precision) {
            $complete = $rows->isNotEmpty() && $rows->every(fn (array $row) => $row[$field] !== null);
            $completeness[$field] = $complete;
            $values[$field] = $complete
                ? round($rows->sum(fn (array $row) => (float) $row[$field]), $precision)
                : null;
        }

        return [
            'values' => $values,
            'completeness' => $completeness,
            'data_complete' => $rows->isNotEmpty() && ! in_array(false, $completeness, true),
        ];
    }
}
