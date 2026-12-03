<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingDay extends Model
{
    use HasFactory;

    protected $fillable = ['training_plan_id', 'name', 'position', 'notes'];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(TrainingPlan::class, 'training_plan_id');
    }

    public function plannedExercises(): HasMany
    {
        return $this->hasMany(PlannedExercise::class)->orderBy('position')->orderBy('id');
    }
}
