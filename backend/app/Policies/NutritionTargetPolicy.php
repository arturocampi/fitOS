<?php

namespace App\Policies;

use App\Models\NutritionTarget;
use App\Models\User;

class NutritionTargetPolicy
{
    public function view(User $user, NutritionTarget $target): bool
    {
        return $target->user_id === $user->id;
    }

    public function update(User $user, NutritionTarget $target): bool
    {
        return $this->view($user, $target);
    }

    public function delete(User $user, NutritionTarget $target): bool
    {
        return $this->view($user, $target);
    }
}
