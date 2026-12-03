<?php

namespace App\Models;

use App\Domain\Nutrition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NutritionMealSummary extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'consumed_on', 'meal_name', 'meal_type', 'source_key', 'notes',
        'energy_kcal', 'protein_g', 'carbohydrates_g', 'fat_g', 'fiber_g',
    ];

    protected function casts(): array
    {
        return ['consumed_on' => 'immutable_date', ...array_fill_keys(array_keys(Nutrition::FIELDS), 'float')];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function setConsumedOnAttribute(mixed $value): void
    {
        $this->attributes['consumed_on'] = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : substr($value, 0, 10);
    }
}
