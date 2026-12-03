<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WorkoutSet;

class WorkoutSetPolicy
{
    public function update(User $user, WorkoutSet $workoutSet): bool
    {
        return $user->id === $workoutSet->workoutExercise->session->user_id;
    }

    public function delete(User $user, WorkoutSet $workoutSet): bool
    {
        return $this->update($user, $workoutSet);
    }
}
