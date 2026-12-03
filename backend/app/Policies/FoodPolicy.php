<?php

namespace App\Policies;

use App\Models\Food;
use App\Models\User;

class FoodPolicy
{
    public function view(User $user, Food $food): bool
    {
        return $food->user_id === $user->id;
    }

    public function update(User $user, Food $food): bool
    {
        return $this->view($user, $food);
    }

    public function delete(User $user, Food $food): bool
    {
        return $this->view($user, $food);
    }
}
