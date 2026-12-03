<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MealTemplateItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'meal_template_id',
        'food_id',
        'food_serving_id',
        'grams',
        'position',
    ];

    protected function casts(): array
    {
        return ['grams' => 'decimal:3'];
    }

    public function meal(): BelongsTo
    {
        return $this->belongsTo(MealTemplate::class, 'meal_template_id');
    }

    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class);
    }

    public function serving(): BelongsTo
    {
        return $this->belongsTo(FoodServing::class, 'food_serving_id');
    }
}
