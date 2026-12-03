<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;
    use Notifiable;
    protected $attributes = ['role' => 'user', 'is_active' => true, 'admin_version' => 0];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function measurements(): HasMany
    {
        return $this->hasMany(BodyMeasurement::class);
    }

    public function goals(): HasMany
    {
        return $this->hasMany(Goal::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(MeasurementDocument::class);
    }

    public function exercises(): HasMany
    {
        return $this->hasMany(Exercise::class);
    }

    public function foods(): HasMany
    {
        return $this->hasMany(Food::class);
    }

    public function mealTemplates(): HasMany
    {
        return $this->hasMany(MealTemplate::class);
    }

    public function nutritionTargets(): HasMany
    {
        return $this->hasMany(NutritionTarget::class);
    }

    public function foodIntakes(): HasMany
    {
        return $this->hasMany(FoodIntake::class);
    }

    public function nutritionMealSummaries(): HasMany
    {
        return $this->hasMany(NutritionMealSummary::class);
    }

    public function trainingPlans(): HasMany
    {
        return $this->hasMany(TrainingPlan::class);
    }

    public function workoutSessions(): HasMany
    {
        return $this->hasMany(WorkoutSession::class);
    }

    public function dailyStepLogs(): HasMany
    {
        return $this->hasMany(DailyStepLog::class);
    }

    public function cardioSessions(): HasMany
    {
        return $this->hasMany(CardioSession::class);
    }

    public function sleepLogs(): HasMany
    {
        return $this->hasMany(SleepLog::class);
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'admin_version' => 'integer',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
