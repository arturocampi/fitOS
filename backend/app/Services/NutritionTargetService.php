<?php

namespace App\Services;

use App\Domain\Nutrition;
use App\Models\NutritionTarget;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NutritionTargetService
{
    public function query(User $user): Builder
    {
        return $user->nutritionTargets()->getQuery()
            ->orderByDesc('starts_on')
            ->orderByDesc('id');
    }

    public function create(User $user, array $data): NutritionTarget
    {
        return DB::transaction(function () use ($user, $data) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $this->validateState($data);
            $this->ensureNoOverlap($user, $data['starts_on'], $data['ends_on'] ?? null);

            return $user->nutritionTargets()->create($data);
        });
    }

    public function update(NutritionTarget $target, array $data): NutritionTarget
    {
        return DB::transaction(function () use ($target, $data) {
            User::whereKey($target->user_id)->lockForUpdate()->firstOrFail();
            $target->refresh();
            $this->validateState(array_replace($target->getAttributes(), $data));
            $starts = $data['starts_on'] ?? $target->starts_on->format('Y-m-d');
            $ends = array_key_exists('ends_on', $data)
                ? $data['ends_on']
                : $target->ends_on?->format('Y-m-d');
            $this->ensureNoOverlap($target->user, $starts, $ends, $target->id);
            $target->update($data);

            return $target;
        });
    }

    private function validateState(array $data): void
    {
        if (!empty($data['ends_on']) && $data['ends_on'] < $data['starts_on']) {
            throw ValidationException::withMessages(['ends_on' => 'La fecha final no puede ser anterior a la inicial.']);
        }
        if (!collect(array_keys(Nutrition::FIELDS))->contains(fn ($key) => isset($data[$key]))) {
            throw ValidationException::withMessages(['energy_kcal' => 'Introduce al menos un objetivo nutricional.']);
        }
    }

    public function forDate(User $user, string $date): ?NutritionTarget
    {
        return $user->nutritionTargets()
            ->whereDate('starts_on', '<=', $date)
            ->where(function (Builder $query) use ($date) {
                $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $date);
            })
            ->orderByDesc('starts_on')
            ->first();
    }

    private function ensureNoOverlap(User $user, string $starts, ?string $ends, ?int $except = null): void
    {
        $query = $user->nutritionTargets()
            ->whereDate('starts_on', '<=', $ends ?? '9999-12-31')
            ->where(function (Builder $query) use ($starts) {
                $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $starts);
            });
        if ($except !== null) {
            $query->whereKeyNot($except);
        }
        if ($query->exists()) {
            throw ValidationException::withMessages([
                'starts_on' => 'El período se solapa con otro objetivo nutricional.',
            ]);
        }
    }
}
