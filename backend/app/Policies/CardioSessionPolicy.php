<?php

namespace App\Policies;

use App\Models\CardioSession;
use App\Models\User;

class CardioSessionPolicy
{
    public function view(User $user, CardioSession $cardio): bool
    {
        return $cardio->user_id === $user->id;
    }

    public function update(User $user, CardioSession $cardio): bool
    {
        return $this->view($user, $cardio);
    }

    public function delete(User $user, CardioSession $cardio): bool
    {
        return $this->view($user, $cardio);
    }
}
