<?php

namespace App\Policies;

use App\Models\FoodIntake;
use App\Models\User;

class FoodIntakePolicy
{
    public function view(User $user, FoodIntake $intake): bool
    {
        return $intake->user_id === $user->id;
    }

    public function update(User $user, FoodIntake $intake): bool
    {
        return $this->view($user, $intake);
    }

    public function delete(User $user, FoodIntake $intake): bool
    {
        return $this->view($user, $intake);
    }
}
