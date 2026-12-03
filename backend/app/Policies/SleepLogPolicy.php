<?php

namespace App\Policies;

use App\Models\SleepLog;
use App\Models\User;

class SleepLogPolicy
{
    public function view(User $user, SleepLog $sleep): bool
    {
        return $sleep->user_id === $user->id;
    }

    public function update(User $user, SleepLog $sleep): bool
    {
        return $this->view($user, $sleep);
    }

    public function delete(User $user, SleepLog $sleep): bool
    {
        return $this->view($user, $sleep);
    }
}
