<?php

namespace App\Policies;

use App\Models\BodyMeasurement;
use App\Models\User;

class BodyMeasurementPolicy
{
    public function view(User $user, BodyMeasurement $record): bool
    {
        return $record->user_id === $user->id;
    }

    public function update(User $user, BodyMeasurement $record): bool
    {
        return $this->view($user, $record);
    }

    public function delete(User $user, BodyMeasurement $record): bool
    {
        return $this->view($user, $record);
    }
}
