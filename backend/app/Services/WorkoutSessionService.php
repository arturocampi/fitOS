<?php

namespace App\Services;

use App\Models\Exercise;
use App\Models\TrainingDay;
use App\Models\User;
use App\Models\WorkoutExercise;
use App\Models\WorkoutSession;
use App\Models\WorkoutSet;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WorkoutSessionService
{
    public function load(WorkoutSession $session): WorkoutSession
    {
        return $session->load(['workoutExercises.sets']);
    }

    public function filteredQuery(User $user, array $filters): Builder
    {
        $query = WorkoutSession::query()
            ->whereBelongsTo($user)
            ->with(['workoutExercises.sets']);
        if (($filters['status'] ?? 'all') !== 'all') {
            $query->where('status', $filters['status']);
        }

        $timezone = $user->profile?->timezone ?? 'Europe/Madrid';
        if (! empty($filters['from'])) {
            $query->where('started_at', '>=', CarbonImmutable::parse($filters['from'].' 00:00:00', $timezone)->utc());
        }
        if (! empty($filters['to'])) {
            $query->where('started_at', '<=', CarbonImmutable::parse($filters['to'].' 23:59:59.999999', $timezone)->utc());
        }

        return $query->orderByDesc('started_at')->orderByDesc('id');
    }

    public function createSession(User $user, array $data): WorkoutSession
    {
        return DB::transaction(function () use ($user, $data) {
            $day = isset($data['training_day_id'])
                ? TrainingDay::with(['plan', 'plannedExercises.exercise'])->findOrFail($data['training_day_id'])
                : null;
            $session = $user->workoutSessions()->createOrFirst(
                ['client_request_id' => $data['client_request_id']],
                [
                    'training_plan_id' => $day?->training_plan_id,
                    'training_day_id' => $day?->id,
                    'plan_name' => $day?->plan->name,
                    'day_name' => $day?->name,
                    'started_at' => isset($data['started_at']) ? CarbonImmutable::parse($data['started_at'])->utc() : now(),
                    'status' => 'in_progress',
                    'notes' => $data['notes'] ?? null,
                ]
            );

            if (! $session->wasRecentlyCreated || ! $day) {
                return $this->load($session);
            }

            foreach ($day->plannedExercises as $planned) {
                $workoutExercise = $session->workoutExercises()->create([
                    'exercise_id' => $planned->exercise_id,
                    'position' => $planned->position,
                    'name' => $planned->exercise->name,
                    'primary_muscle_group' => $planned->exercise->primary_muscle_group,
                    'equipment' => $planned->exercise->equipment,
                    'instructions' => $planned->exercise->instructions,
                    'planned_sets' => $planned->target_sets,
                    'planned_reps_min' => $planned->target_reps_min,
                    'planned_reps_max' => $planned->target_reps_max,
                    'planned_load_kg' => $planned->target_load_kg,
                    'planned_effort_type' => $planned->effort_type,
                    'planned_effort' => $planned->target_effort,
                    'planned_rest_seconds' => $planned->rest_seconds,
                    'notes' => $planned->notes,
                ]);
                for ($position = 1; $position <= $planned->target_sets; $position++) {
                    $workoutExercise->sets()->create([
                        'client_request_id' => (string) Str::uuid(),
                        'position' => $position,
                        'set_type' => 'working',
                        'rest_seconds' => $planned->rest_seconds,
                    ]);
                }
            }

            return $this->load($session);
        });
    }

    public function addExercise(WorkoutSession $session, Exercise $exercise, array $data): WorkoutExercise
    {
        return DB::transaction(function () use ($session, $exercise, $data) {
            $this->inProgress($session);
            $position = ((int) $session->workoutExercises()->max('position')) + 1;
            $workoutExercise = $session->workoutExercises()->createOrFirst(
                ['client_request_id' => $data['client_request_id']],
                [
                    'exercise_id' => $exercise->id,
                    'position' => $position,
                    'name' => $exercise->name,
                    'primary_muscle_group' => $exercise->primary_muscle_group,
                    'equipment' => $exercise->equipment,
                    'instructions' => $exercise->instructions,
                    'notes' => $data['notes'] ?? null,
                ]
            );
            if ($workoutExercise->wasRecentlyCreated) {
                $workoutExercise->sets()->create([
                    'client_request_id' => (string) Str::uuid(),
                    'position' => 1,
                    'set_type' => 'working',
                ]);
            }

            return $workoutExercise;
        });
    }

    public function updateExercise(WorkoutExercise $workoutExercise, array $data): void
    {
        DB::transaction(function () use ($workoutExercise, $data) {
            $this->inProgress($workoutExercise->session);
            if (isset($data['exercise_id']) && $data['exercise_id'] !== $workoutExercise->exercise_id) {
                $exercise = Exercise::findOrFail($data['exercise_id']);
                $data = [...$data,
                    'name' => $exercise->name,
                    'primary_muscle_group' => $exercise->primary_muscle_group,
                    'equipment' => $exercise->equipment,
                    'instructions' => $exercise->instructions,
                ];
            }
            $workoutExercise->update($data);
        });
    }

    public function deleteExercise(WorkoutExercise $workoutExercise): void
    {
        DB::transaction(function () use ($workoutExercise) {
            $session = $workoutExercise->session;
            $this->inProgress($session);
            $workoutExercise->delete();
            $this->compact($session->workoutExercises()->get());
        });
    }

    public function createSet(WorkoutExercise $workoutExercise, array $data): WorkoutSet
    {
        return DB::transaction(function () use ($workoutExercise, $data) {
            $this->inProgress($workoutExercise->session);
            $position = ((int) $workoutExercise->sets()->max('position')) + 1;

            return $workoutExercise->sets()->createOrFirst(
                ['client_request_id' => $data['client_request_id']],
                [...$data, 'position' => $position]
            );
        });
    }

    public function deleteSet(WorkoutSet $workoutSet): void
    {
        DB::transaction(function () use ($workoutSet) {
            $workoutExercise = $workoutSet->workoutExercise;
            $this->inProgress($workoutExercise->session);
            $workoutSet->delete();
            $this->compact($workoutExercise->sets()->get());
        });
    }

    public function complete(WorkoutSession $session): void
    {
        DB::transaction(function () use ($session) {
            $this->inProgress($session);
            if ($session->status !== 'in_progress') {
                throw ValidationException::withMessages(['status' => 'Solo una sesión en curso puede completarse.']);
            }
            if (! $session->workoutExercises()->whereHas('sets', fn ($query) => $query->where('is_completed', true))->exists()) {
                throw ValidationException::withMessages(['sets' => 'Completa al menos una serie antes de finalizar la sesión.']);
            }
            $session->update(['status' => 'completed', 'ended_at' => now()]);
        });
    }

    public function cancel(WorkoutSession $session): void
    {
        DB::transaction(function () use ($session) {
            $this->inProgress($session);
            if ($session->status !== 'in_progress') {
                throw ValidationException::withMessages(['status' => 'Solo una sesión en curso puede cancelarse.']);
            }
            $session->update(['status' => 'cancelled', 'ended_at' => now()]);
        });
    }

    public function reopen(WorkoutSession $session, bool $confirmed): void
    {
        DB::transaction(function () use ($session, $confirmed) {
            WorkoutSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            $session->refresh();
            if ($session->status === 'in_progress' || ! $confirmed) {
                throw ValidationException::withMessages(['reopen_confirmed' => 'Confirma explícitamente la reapertura de la sesión.']);
            }
            $session->update(['status' => 'in_progress', 'ended_at' => null]);
        });
    }

    private function inProgress(WorkoutSession $session): void
    {
        WorkoutSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
        $session->refresh();
        if ($session->status !== 'in_progress') {
            throw ValidationException::withMessages(['session' => 'Reabre la sesión antes de modificarla.']);
        }
    }

    public function updateSession(WorkoutSession $session, array $data): void
    {
        DB::transaction(function () use ($session, $data) {
            $this->inProgress($session);
            if (isset($data['started_at'])) {
                $data['started_at'] = CarbonImmutable::parse($data['started_at'])->utc();
            }
            $session->update($data);
        });
    }

    public function updateSet(WorkoutSet $set, array $data): void
    {
        DB::transaction(function () use ($set, $data) {
            $this->inProgress($set->workoutExercise->session);
            $set->refresh();
            $values = array_replace($set->getAttributes(), $data);
            if (!empty($values['is_completed']) && $values['repetitions'] === null) {
                throw ValidationException::withMessages(['repetitions' => 'Indica las repeticiones antes de completar la serie.']);
            }
            if (($values['effort_type'] === null) !== ($values['effort_value'] === null) || ($values['effort_type'] === 'rir' && $values['effort_value'] > 5)) {
                throw ValidationException::withMessages(['effort_value' => 'Revisa el tipo y valor del esfuerzo.']);
            }
            $set->update($data);
        });
    }

    private function compact(Collection $items): void
    {
        foreach ($items->values() as $index => $item) {
            if ($item->position !== $index + 1) {
                $item->update(['position' => $index + 1]);
            }
        }
    }
}
