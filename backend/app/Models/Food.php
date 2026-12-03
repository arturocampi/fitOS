<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Food extends Model
{
    use HasFactory;

    protected $table = 'foods';

    protected $fillable = [
        'user_id',
        'name',
        'brand',
        'energy_kcal',
        'protein_g',
        'carbohydrates_g',
        'fat_g',
        'fiber_g',
    ];

    protected function casts(): array
    {
        return [
            'energy_kcal' => 'decimal:2',
            'protein_g' => 'decimal:3',
            'carbohydrates_g' => 'decimal:3',
            'fat_g' => 'decimal:3',
            'fiber_g' => 'decimal:3',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function servings(): HasMany
    {
        return $this->hasMany(FoodServing::class)->orderBy('name')->orderBy('id');
    }

    public function mealTemplateItems(): HasMany
    {
        return $this->hasMany(MealTemplateItem::class);
    }

    public function intakeItems(): HasMany
    {
        return $this->hasMany(FoodIntakeItem::class);
    }
}
