<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ExerciseService
{
    public function filteredQuery(User $user, array $filters): Builder
    {
        $query = $user->exercises()->getQuery();
        $status = $filters['status'] ?? 'active';

        if ($status !== 'all') {
            $query->where('is_active', $status === 'active');
        }
        if (! empty($filters['q'])) {
            $query->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($filters['q']).'%']);
        }
        if (! empty($filters['muscle_group'])) {
            $query->where('primary_muscle_group', $filters['muscle_group']);
        }
        if (! empty($filters['equipment'])) {
            $query->where('equipment', $filters['equipment']);
        }
        return $query->orderBy('name')->orderBy('id');
    }
}
