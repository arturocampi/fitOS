<?php

namespace App\Policies;

use App\Models\Goal;
use App\Models\User;

class GoalPolicy
{
    public function view(User $user, Goal $record): bool
    {
        return $record->user_id === $user->id;
    }

    public function update(User $user, Goal $record): bool
    {
        return $this->view($user, $record);
    }

    public function delete(User $user, Goal $record): bool
    {
        return $this->view($user, $record);
    }
}
