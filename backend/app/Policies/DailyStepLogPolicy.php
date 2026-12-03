<?php

namespace App\Policies;

use App\Models\DailyStepLog;
use App\Models\User;

class DailyStepLogPolicy
{
    public function view(User $user, DailyStepLog $step): bool
    {
        return $step->user_id === $user->id;
    }

    public function update(User $user, DailyStepLog $step): bool
    {
        return $this->view($user, $step);
    }

    public function delete(User $user, DailyStepLog $step): bool
    {
        return $this->view($user, $step);
    }
}
