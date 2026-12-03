<?php

namespace App\Policies;

use App\Models\NutritionMealSummary;
use App\Models\User;

class NutritionMealSummaryPolicy
{
    public function delete(User $user, NutritionMealSummary $summary): bool
    {
        return $summary->user_id === $user->id;
    }
}
