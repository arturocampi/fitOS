<?php

namespace App\Policies;

use App\Models\TrainingDay;
use App\Models\User;

class TrainingDayPolicy
{
    public function update(User $user, TrainingDay $day): bool
    {
        return $user->id === $day->plan->user_id;
    }

    public function delete(User $user, TrainingDay $day): bool
    {
        return $this->update($user, $day);
    }
}
