<?php

namespace App\Policies;

use App\Models\MealTemplateItem;
use App\Models\User;

class MealTemplateItemPolicy
{
    public function update(User $user, MealTemplateItem $item): bool
    {
        return $item->meal->user_id === $user->id;
    }

    public function delete(User $user, MealTemplateItem $item): bool
    {
        return $this->update($user, $item);
    }
}
