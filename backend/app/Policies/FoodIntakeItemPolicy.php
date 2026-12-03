<?php

namespace App\Policies;

use App\Models\FoodIntakeItem;
use App\Models\User;

class FoodIntakeItemPolicy
{
    public function update(User $user, FoodIntakeItem $item): bool
    {
        return $item->intake->user_id === $user->id;
    }

    public function delete(User $user, FoodIntakeItem $item): bool
    {
        return $this->update($user, $item);
    }
}
