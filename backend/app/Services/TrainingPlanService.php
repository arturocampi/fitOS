<?php

namespace App\Services;

use App\Models\PlannedExercise;
use App\Models\TrainingDay;
use App\Models\TrainingPlan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrainingPlanService
{
    public function load(TrainingPlan $plan): TrainingPlan
    {
        return $plan->load(['days.plannedExercises.exercise']);
    }

    public function createDay(TrainingPlan $plan, array $data): TrainingDay
    {
        return DB::transaction(function () use ($plan, $data) {
            TrainingPlan::whereKey($plan->id)->lockForUpdate()->firstOrFail();
            $position = ((int) $plan->days()->max('position')) + 1;

            return $plan->days()->create([...$data, 'position' => $position]);
        });
    }

    public function createPlannedExercise(TrainingDay $day, array $data): PlannedExercise
    {
        return DB::transaction(function () use ($day, $data) {
            TrainingDay::whereKey($day->id)->lockForUpdate()->firstOrFail();
            $position = ((int) $day->plannedExercises()->max('position')) + 1;

            return $day->plannedExercises()->create([...$data, 'position' => $position]);
        });
    }

    public function deleteDay(TrainingDay $day): void
    {
        DB::transaction(function () use ($day) {
            $plan = $day->plan;
            TrainingPlan::whereKey($plan->id)->lockForUpdate()->firstOrFail();
            $day->delete();
            $this->compact($plan->days()->get());
        });
    }

    public function deletePlannedExercise(PlannedExercise $plannedExercise): void
    {
        DB::transaction(function () use ($plannedExercise) {
            $day = $plannedExercise->day;
            TrainingDay::whereKey($day->id)->lockForUpdate()->firstOrFail();
            $plannedExercise->delete();
            $this->compact($day->plannedExercises()->get());
        });
    }

    public function reorderDays(TrainingPlan $plan, array $ids): void
    {
        DB::transaction(function () use ($plan, $ids) {
            TrainingPlan::whereKey($plan->id)->lockForUpdate()->firstOrFail();
            $this->reorder($plan->days()->get(), $ids, 'días');
        });
    }

    public function reorderExercises(TrainingDay $day, array $ids): void
    {
        DB::transaction(function () use ($day, $ids) {
            TrainingDay::whereKey($day->id)->lockForUpdate()->firstOrFail();
            $this->reorder($day->plannedExercises()->get(), $ids, 'ejercicios');
        });
    }

    private function reorder(Collection $items, array $ids, string $label): void
    {
        $current = $items->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
        $requested = collect($ids)->map(fn ($id) => (int) $id)->sort()->values()->all();
        if ($current !== $requested) {
            throw ValidationException::withMessages(['ids' => "La secuencia debe contener todos los {$label} propios una sola vez."]);
        }

        DB::transaction(function () use ($items, $ids) {
            $offset = count($ids) + 1000;
            foreach ($items as $item) {
                $item->update(['position' => $item->position + $offset]);
            }
            foreach ($ids as $index => $id) {
                $items->firstWhere('id', (int) $id)->update(['position' => $index + 1]);
            }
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
