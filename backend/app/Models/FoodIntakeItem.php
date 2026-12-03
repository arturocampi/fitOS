<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FoodIntakeItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'food_intake_id',
        'food_id',
        'position',
        'name_snapshot',
        'brand_snapshot',
        'grams',
        'energy_kcal_per_100g',
        'protein_g_per_100g',
        'carbohydrates_g_per_100g',
        'fat_g_per_100g',
        'fiber_g_per_100g',
    ];

    protected function casts(): array
    {
        return [
            'grams' => 'decimal:3',
            'energy_kcal_per_100g' => 'decimal:2',
            'protein_g_per_100g' => 'decimal:3',
            'carbohydrates_g_per_100g' => 'decimal:3',
            'fat_g_per_100g' => 'decimal:3',
            'fiber_g_per_100g' => 'decimal:3',
        ];
    }

    public function intake(): BelongsTo
    {
        return $this->belongsTo(FoodIntake::class, 'food_intake_id');
    }

    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class);
    }
}
