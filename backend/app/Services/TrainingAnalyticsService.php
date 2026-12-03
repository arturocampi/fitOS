<?php

namespace App\Services;

use App\Models\User;
use App\Models\WorkoutExercise;
use App\Models\WorkoutSession;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class TrainingAnalyticsService
{
    public function analytics(User $user, array $filters): array
    {
        $timezone = $user->profile?->timezone ?? 'Europe/Madrid';
        $sessions = $this->sessions($user, $filters, $timezone)->get();
        $series = [];
        $completedWorkingSets = 0;
        $knownVolumeSets = 0;
        $unknownVolumeSets = 0;
        $totalVolume = 0.0;

        foreach ($sessions as $session) {
            $sessionVolume = 0.0;
            $sessionKnown = 0;
            $sessionCompleted = 0;

            foreach ($this->exercises($session, $filters) as $workoutExercise) {
                foreach ($workoutExercise->sets as $set) {
                    if (! $set->is_completed || $set->set_type !== 'working') {
                        continue;
                    }
                    $completedWorkingSets++;
                    $sessionCompleted++;
                    if ($set->load_kg === null || $set->repetitions === null) {
                        $unknownVolumeSets++;

                        continue;
                    }
                    $volume = $set->load_kg * $set->repetitions;
                    $knownVolumeSets++;
                    $sessionKnown++;
                    $sessionVolume += $volume;
                    $totalVolume += $volume;
                }
            }

            $series[] = [
                'session_id' => $session->id,
                'started_at' => $session->started_at->toISOString(),
                'day_name' => $session->day_name,
                'volume_kg' => $sessionKnown ? round($sessionVolume, 2) : null,
                'completed_working_sets' => $sessionCompleted,
                'known_volume_sets' => $sessionKnown,
            ];
        }

        return [
            'filters' => $this->appliedFilters($filters, $timezone),
            'summary' => [
                'completed_sessions' => $sessions->count(),
                'completed_working_sets' => $completedWorkingSets,
                'known_volume_sets' => $knownVolumeSets,
                'unknown_volume_sets' => $unknownVolumeSets,
                'total_volume_kg' => $knownVolumeSets ? round($totalVolume, 2) : null,
            ],
            'series' => $series,
        ];
    }

    public function records(User $user, array $filters): array
    {
        $timezone = $user->profile?->timezone ?? 'Europe/Madrid';
        $sessions = $this->sessions($user, $filters, $timezone)->get();
        $records = [];

        foreach ($sessions as $session) {
            foreach ($this->exercises($session, $filters) as $workoutExercise) {
                $key = $workoutExercise->exercise_id
                    ? 'exercise:'.$workoutExercise->exercise_id
                    : 'snapshot:'.implode('|', [
                        $workoutExercise->name,
                        $workoutExercise->primary_muscle_group,
                        $workoutExercise->equipment,
                    ]);
                foreach ($workoutExercise->sets as $set) {
                    if (! $set->is_completed || $set->set_type !== 'working') {
                        continue;
                    }
                    $records[$key] ??= $this->emptyRecord($key, $workoutExercise);
                    $records[$key]['exercise_name'] = $workoutExercise->name;
                    $records[$key]['primary_muscle_group'] = $workoutExercise->primary_muscle_group;
                    $records[$key]['equipment'] = $workoutExercise->equipment;

                    if ($set->load_kg === null || $set->repetitions === null) {
                        continue;
                    }
                    $candidate = [
                        'load_kg' => round($set->load_kg, 2),
                        'repetitions' => $set->repetitions,
                        'session_id' => $session->id,
                        'performed_at' => $session->started_at->toISOString(),
                    ];
                    if ($this->isHigherLoad($candidate, $records[$key]['max_load'])) {
                        $records[$key]['max_load'] = $candidate;
                    }

                    $volume = round($set->load_kg * $set->repetitions, 2);
                    $bestSet = [...$candidate, 'volume_kg' => $volume];
                    if ($this->isBetterSet($bestSet, $records[$key]['best_set'])) {
                        $records[$key]['best_set'] = $bestSet;
                    }

                    if ($set->load_kg > 0 && $set->repetitions >= 1 && $set->repetitions <= 10) {
                        $estimate = [...$candidate,
                            'value_kg' => round($set->load_kg * (1 + $set->repetitions / 30), 2),
                            'kind' => 'estimated',
                        ];
                        if ($this->isHigherEstimate($estimate, $records[$key]['estimated_1rm'])) {
                            $records[$key]['estimated_1rm'] = $estimate;
                        }
                    }
                }
            }
        }

        $records = array_values($records);
        usort($records, fn ($first, $second) => strnatcasecmp($first['exercise_name'], $second['exercise_name']));

        return [
            'filters' => $this->appliedFilters($filters, $timezone),
            'formula' => [
                'key' => 'epley',
                'label' => 'Epley',
                'expression' => 'carga × (1 + repeticiones / 30)',
                'minimum_repetitions' => 1,
                'maximum_repetitions' => 10,
            ],
            'records' => $records,
        ];
    }

    private function sessions(User $user, array $filters, string $timezone): Builder
    {
        $query = WorkoutSession::query()
            ->whereBelongsTo($user)
            ->where('status', 'completed')
            ->with(['workoutExercises.sets'])
            ->orderBy('started_at')
            ->orderBy('id');

        if (! empty($filters['exercise_id'])) {
            $query->whereHas('workoutExercises', fn ($exerciseQuery) => $exerciseQuery
                ->where('exercise_id', $filters['exercise_id']));
        }
        if (! empty($filters['from'])) {
            $query->where('started_at', '>=', CarbonImmutable::parse($filters['from'].' 00:00:00', $timezone)->utc());
        }
        if (! empty($filters['to'])) {
            $query->where('started_at', '<=', CarbonImmutable::parse($filters['to'].' 23:59:59.999999', $timezone)->utc());
        }

        return $query;
    }

    private function exercises(WorkoutSession $session, array $filters): Collection
    {
        if (empty($filters['exercise_id'])) {
            return $session->workoutExercises;
        }

        return $session->workoutExercises
            ->where('exercise_id', (int) $filters['exercise_id'])
            ->values();
    }

    private function appliedFilters(array $filters, string $timezone): array
    {
        return [
            'from' => $filters['from'] ?? null,
            'to' => $filters['to'] ?? null,
            'exercise_id' => isset($filters['exercise_id']) ? (int) $filters['exercise_id'] : null,
            'timezone' => $timezone,
        ];
    }

    private function emptyRecord(string $key, WorkoutExercise $workoutExercise): array
    {
        return [
            'key' => $key,
            'exercise_id' => $workoutExercise->exercise_id,
            'exercise_name' => $workoutExercise->name,
            'primary_muscle_group' => $workoutExercise->primary_muscle_group,
            'equipment' => $workoutExercise->equipment,
            'max_load' => null,
            'best_set' => null,
            'estimated_1rm' => null,
        ];
    }

    private function isHigherLoad(array $candidate, ?array $current): bool
    {
        return $current === null
            || $candidate['load_kg'] > $current['load_kg']
            || ($candidate['load_kg'] === $current['load_kg'] && $candidate['repetitions'] > $current['repetitions']);
    }

    private function isBetterSet(array $candidate, ?array $current): bool
    {
        return $current === null
            || $candidate['volume_kg'] > $current['volume_kg']
            || ($candidate['volume_kg'] === $current['volume_kg'] && $candidate['load_kg'] > $current['load_kg'])
            || ($candidate['volume_kg'] === $current['volume_kg']
                && $candidate['load_kg'] === $current['load_kg']
                && $candidate['repetitions'] > $current['repetitions']);
    }

    private function isHigherEstimate(array $candidate, ?array $current): bool
    {
        return $current === null || $candidate['value_kg'] > $current['value_kg'];
    }
}
