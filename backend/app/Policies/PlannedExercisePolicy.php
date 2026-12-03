<?php

namespace App\Policies;

use App\Models\PlannedExercise;
use App\Models\User;

class PlannedExercisePolicy
{
    public function update(User $user, PlannedExercise $plannedExercise): bool
    {
        return $user->id === $plannedExercise->day->plan->user_id;
    }

    public function delete(User $user, PlannedExercise $plannedExercise): bool
    {
        return $this->update($user, $plannedExercise);
    }
}
