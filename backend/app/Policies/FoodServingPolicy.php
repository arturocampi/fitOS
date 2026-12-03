<?php

namespace App\Policies;

use App\Models\FoodServing;
use App\Models\User;

class FoodServingPolicy
{
    public function update(User $user, FoodServing $serving): bool
    {
        return $serving->food->user_id === $user->id;
    }

    public function delete(User $user, FoodServing $serving): bool
    {
        return $this->update($user, $serving);
    }
}
