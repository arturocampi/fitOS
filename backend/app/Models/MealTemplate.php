<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MealTemplate extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'name', 'notes'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(MealTemplateItem::class)->orderBy('position')->orderBy('id');
    }

    public function intakes(): HasMany
    {
        return $this->hasMany(FoodIntake::class);
    }
}
