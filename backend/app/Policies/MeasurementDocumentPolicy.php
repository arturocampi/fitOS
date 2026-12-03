<?php

namespace App\Policies;

use App\Models\MeasurementDocument;
use App\Models\User;

class MeasurementDocumentPolicy
{
    public function view(User $user, MeasurementDocument $record): bool
    {
        return $record->user_id === $user->id;
    }

    public function update(User $user, MeasurementDocument $record): bool
    {
        return $this->view($user, $record);
    }

    public function delete(User $user, MeasurementDocument $record): bool
    {
        return $this->view($user, $record);
    }
}
