<?php

namespace App\Policies;

use App\Models\MealTemplate;
use App\Models\User;

class MealTemplatePolicy
{
    public function view(User $user, MealTemplate $meal): bool
    {
        return $meal->user_id === $user->id;
    }

    public function update(User $user, MealTemplate $meal): bool
    {
        return $this->view($user, $meal);
    }

    public function delete(User $user, MealTemplate $meal): bool
    {
        return $this->view($user, $meal);
    }
}
