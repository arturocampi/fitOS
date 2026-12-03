<?php

namespace App\Policies;

use App\Models\TrainingPlan;
use App\Models\User;

class TrainingPlanPolicy
{
    public function view(User $user, TrainingPlan $plan): bool
    {
        return $user->id === $plan->user_id;
    }

    public function update(User $user, TrainingPlan $plan): bool
    {
        return $this->view($user, $plan);
    }

    public function delete(User $user, TrainingPlan $plan): bool
    {
        return $this->view($user, $plan);
    }
}
