<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FoodIntake extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'meal_template_id',
        'client_request_id',
        'consumed_at',
        'meal_type',
        'name',
        'notes',
    ];

    protected function casts(): array
    {
        return ['consumed_at' => 'immutable_datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mealTemplate(): BelongsTo
    {
        return $this->belongsTo(MealTemplate::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(FoodIntakeItem::class)->orderBy('position')->orderBy('id');
    }
}
