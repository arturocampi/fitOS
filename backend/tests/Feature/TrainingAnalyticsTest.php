<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\User;
use App\Models\WorkoutExercise;
use App\Models\WorkoutSession;
use App\Models\WorkoutSet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrainingAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_volume_and_records_use_only_completed_working_sets_with_known_data(): void
    {
        $user = User::factory()->create();
        $user->profile()->create(['timezone' => 'Europe/Madrid', 'unit_system' => 'metric']);
        $exercise = Exercise::factory()->for($user)->create(['name' => 'Press banca']);
        $otherExercise = Exercise::factory()->for($user)->create(['name' => 'Remo']);
        $first = $this->workoutSessionFixture($user, '2026-11-08T23:00:00Z');
        $firstExercise = $this->workoutExercise($first, $exercise);
        $this->set($firstExercise, 1, 'working', true, 100, 5);
        $this->set($firstExercise, 2, 'working', true, null, 8);
        $this->set($firstExercise, 3, 'warmup', true, 200, 10);
        $this->set($firstExercise, 4, 'working', false, 300, 2);
        $this->set($firstExercise, 5, 'working', true, 0, 10);

        $second = $this->workoutSessionFixture($user, '2026-11-09T22:59:59Z');
        $secondExercise = $this->workoutExercise($second, $exercise);
        $this->set($secondExercise, 1, 'working', true, 120, 3);
        $this->set($secondExercise, 2, 'working', true, 200, 11);
        $row = $this->workoutExercise($second, $otherExercise, 2);
        $this->set($row, 1, 'working', true, 50, 10);

        $cancelled = $this->workoutSessionFixture($user, '2026-11-09T12:00:00Z', 'cancelled');
        $cancelledExercise = $this->workoutExercise($cancelled, $exercise);
        $this->set($cancelledExercise, 1, 'working', true, 999, 1);
        $outside = $this->workoutSessionFixture($user, '2026-11-08T22:59:59Z');
        $outsideExercise = $this->workoutExercise($outside, $exercise);
        $this->set($outsideExercise, 1, 'working', true, 500, 1);

        $foreign = User::factory()->create();
        $foreignSession = $this->workoutSessionFixture($foreign, '2026-11-09T10:00:00Z');
        $foreignExercise = $this->workoutExercise($foreignSession, Exercise::factory()->for($foreign)->create());
        $this->set($foreignExercise, 1, 'working', true, 1000, 10);
        $this->actingAs($user);

        $query = '?from=2026-11-09&to=2026-11-09&exercise_id='.$exercise->id;
        $this->getJson('/api/v1/training/analytics'.$query)
            ->assertOk()
            ->assertJsonPath('data.filters.timezone', 'Europe/Madrid')
            ->assertJsonPath('data.summary.completed_sessions', 2)
            ->assertJsonPath('data.summary.completed_working_sets', 5)
            ->assertJsonPath('data.summary.known_volume_sets', 4)
            ->assertJsonPath('data.summary.unknown_volume_sets', 1)
            ->assertJsonPath('data.summary.total_volume_kg', 3060)
            ->assertJsonPath('data.series.0.volume_kg', 500)
            ->assertJsonPath('data.series.1.volume_kg', 2560);

        $this->getJson('/api/v1/training/records'.$query)
            ->assertOk()
            ->assertJsonCount(1, 'data.records')
            ->assertJsonPath('data.formula.key', 'epley')
            ->assertJsonPath('data.formula.maximum_repetitions', 10)
            ->assertJsonPath('data.records.0.exercise_name', 'Press banca')
            ->assertJsonPath('data.records.0.max_load.load_kg', 200)
            ->assertJsonPath('data.records.0.max_load.repetitions', 11)
            ->assertJsonPath('data.records.0.best_set.volume_kg', 2200)
            ->assertJsonPath('data.records.0.estimated_1rm.value_kg', 132)
            ->assertJsonPath('data.records.0.estimated_1rm.kind', 'estimated');
    }

    public function test_null_and_zero_are_distinct_and_estimates_require_positive_load(): void
    {
        $user = User::factory()->create();
        $unknownExercise = Exercise::factory()->for($user)->create(['name' => 'Carga desconocida']);
        $zeroExercise = Exercise::factory()->for($user)->create(['name' => 'Carga cero']);
        $session = $this->workoutSessionFixture($user, '2026-11-09T10:00:00Z');
        $unknown = $this->workoutExercise($session, $unknownExercise);
        $this->set($unknown, 1, 'working', true, null, 12);
        $zero = $this->workoutExercise($session, $zeroExercise, 2);
        $this->set($zero, 1, 'working', true, 0, 12);
        $this->actingAs($user);

        $unknownQuery = '?exercise_id='.$unknownExercise->id;
        $this->getJson('/api/v1/training/analytics'.$unknownQuery)
            ->assertOk()
            ->assertJsonPath('data.summary.total_volume_kg', null)
            ->assertJsonPath('data.summary.known_volume_sets', 0)
            ->assertJsonPath('data.summary.unknown_volume_sets', 1)
            ->assertJsonPath('data.series.0.volume_kg', null);
        $this->getJson('/api/v1/training/records'.$unknownQuery)
            ->assertOk()
            ->assertJsonPath('data.records.0.max_load', null)
            ->assertJsonPath('data.records.0.best_set', null)
            ->assertJsonPath('data.records.0.estimated_1rm', null);

        $zeroQuery = '?exercise_id='.$zeroExercise->id;
        $this->getJson('/api/v1/training/analytics'.$zeroQuery)
            ->assertOk()
            ->assertJsonPath('data.summary.total_volume_kg', 0)
            ->assertJsonPath('data.summary.known_volume_sets', 1)
            ->assertJsonPath('data.summary.unknown_volume_sets', 0);
        $this->getJson('/api/v1/training/records'.$zeroQuery)
            ->assertOk()
            ->assertJsonPath('data.records.0.max_load.load_kg', 0)
            ->assertJsonPath('data.records.0.best_set.volume_kg', 0)
            ->assertJsonPath('data.records.0.estimated_1rm', null);
    }

    public function test_filters_are_validated_and_private(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $foreignExercise = Exercise::factory()->for($other)->create();

        $this->getJson('/api/v1/training/analytics')->assertUnauthorized();
        $this->actingAs($user);
        $this->getJson('/api/v1/training/analytics?exercise_id='.$foreignExercise->id)
            ->assertUnprocessable()->assertJsonValidationErrors('exercise_id');
        $this->getJson('/api/v1/training/records?from=2026-11-10&to=2026-11-09')
            ->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->getJson('/api/v1/training/analytics?from=09-11-2026')
            ->assertUnprocessable()->assertJsonValidationErrors('from');
    }

    private function workoutSessionFixture(User $user, string $startedAt, string $status = 'completed'): WorkoutSession
    {
        return WorkoutSession::factory()->for($user)->create([
            'started_at' => $startedAt,
            'ended_at' => $status === 'in_progress' ? null : $startedAt,
            'status' => $status,
        ]);
    }

    private function workoutExercise(WorkoutSession $session, Exercise $exercise, int $position = 1): WorkoutExercise
    {
        return WorkoutExercise::factory()->for($session, 'session')->for($exercise)->create([
            'position' => $position,
            'name' => $exercise->name,
            'primary_muscle_group' => $exercise->primary_muscle_group,
            'equipment' => $exercise->equipment,
        ]);
    }

    private function set(
        WorkoutExercise $exercise,
        int $position,
        string $type,
        bool $completed,
        ?float $load,
        ?int $repetitions
    ): WorkoutSet {
        return WorkoutSet::factory()->for($exercise)->create([
            'position' => $position,
            'set_type' => $type,
            'is_completed' => $completed,
            'load_kg' => $load,
            'repetitions' => $repetitions,
        ]);
    }
}
