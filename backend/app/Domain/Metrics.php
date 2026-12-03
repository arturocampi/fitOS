<?php

namespace App\Domain;

final class Metrics
{
    public const UNITS = [
        'weight_kg' => 'kg', 'body_fat_percent' => '%', 'fat_mass_kg' => 'kg',
        'skeletal_muscle_kg' => 'kg', 'lean_mass_kg' => 'kg', 'body_water_kg' => 'kg',
        'basal_metabolic_rate_kcal' => 'kcal', 'visceral_fat_level' => 'nivel',
        'waist_cm' => 'cm', 'chest_cm' => 'cm', 'arm_cm' => 'cm', 'thigh_cm' => 'cm',
    ];

    public static function rules(): array
    {
        $rules = [];
        foreach (self::UNITS as $key => $unit) {
            $rules[$key] = ['nullable', 'numeric', $key === 'body_fat_percent' ? 'min:0' : 'gt:0', 'max:'.match ($unit) {
                '%' => 100, 'kcal' => 15000, default => 1000
            }];
        }

        return $rules;
    }
}
