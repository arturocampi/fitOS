<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FoodServing extends Model
{
    use HasFactory;

    protected $fillable = ['food_id', 'name', 'grams'];

    protected function casts(): array
    {
        return ['grams' => 'decimal:3'];
    }

    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class);
    }

    public function mealTemplateItems(): HasMany
    {
        return $this->hasMany(MealTemplateItem::class);
    }
}
