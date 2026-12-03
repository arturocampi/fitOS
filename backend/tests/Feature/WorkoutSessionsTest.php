<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\PlannedExercise;
use App\Models\TrainingDay;
use App\Models\TrainingPlan;
use App\Models\User;
use App\Models\WorkoutExercise;
use App\Models\WorkoutSession;
use App\Models\WorkoutSet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WorkoutSessionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_start_from_day_is_idempotent_and_preserves_snapshot(): void
    {
        $user = User::factory()->create();
        $exercise = Exercise::factory()->for($user)->create(['name' => 'Press original']);
        $plan = TrainingPlan::factory()->for($user)->create(['name' => 'Plan original']);
        $day = TrainingDay::factory()->for($plan, 'plan')->create(['name' => 'Día original']);
        PlannedExercise::factory()->for($day, 'day')->for($exercise)->create([
            'target_sets' => 3,
            'target_reps_min' => 8,
            'target_reps_max' => 10,
            'target_load_kg' => 75,
            'effort_type' => 'rir',
            'target_effort' => 2,
            'rest_seconds' => 90,
        ]);
        $this->actingAs($user);
        $key = (string) Str::uuid();

        $response = $this->postJson('/api/v1/training/sessions', [
            'training_day_id' => $day->id,
            'client_request_id' => $key,
            'started_at' => '2026-11-09T09:00:00+01:00',
        ]);
        $response->assertCreated()
            ->assertJsonPath('data.plan_name', 'Plan original')
            ->assertJsonPath('data.day_name', 'Día original')
            ->assertJsonPath('data.workout_exercises.0.name', 'Press original')
            ->assertJsonPath('data.workout_exercises.0.planned_load_kg', 75)
            ->assertJsonCount(3, 'data.workout_exercises.0.sets')
            ->assertJsonPath('data.workout_exercises.0.sets.0.load_kg', null);
        $sessionId = $response->json('data.id');
        $setId = $response->json('data.workout_exercises.0.sets.0.id');

        $this->postJson('/api/v1/training/sessions', [
            'training_day_id' => $day->id,
            'client_request_id' => $key,
        ])->assertOk()->assertJsonPath('data.id', $sessionId);
        $this->assertDatabaseCount('workout_sessions', 1);
        $this->assertDatabaseCount('workout_sets', 3);

        $exercise->update(['name' => 'Press editado']);
        $plan->update(['name' => 'Plan editado']);
        $this->getJson('/api/v1/training/sessions/'.$sessionId)
            ->assertOk()
            ->assertJsonPath('data.plan_name', 'Plan original')
            ->assertJsonPath('data.workout_exercises.0.name', 'Press original');

        $this->patchJson('/api/v1/training/workout-sets/'.$setId, [
            'load_kg' => 77.5,
            'repetitions' => 9,
            'effort_type' => 'rir',
            'effort_value' => 1.5,
            'is_completed' => true,
        ])->assertOk()->assertJsonPath('data.status', 'in_progress');
        $this->postJson('/api/v1/training/sessions/'.$sessionId.'/complete')
            ->assertOk()->assertJsonPath('data.status', 'completed');
        $this->patchJson('/api/v1/training/workout-sets/'.$setId, ['repetitions' => 10])
            ->assertUnprocessable()->assertJsonValidationErrors('session');
        $this->postJson('/api/v1/training/sessions/'.$sessionId.'/reopen')
            ->assertUnprocessable()->assertJsonValidationErrors('reopen_confirmed');
        $this->postJson('/api/v1/training/sessions/'.$sessionId.'/reopen', ['reopen_confirmed' => true])
            ->assertOk()->assertJsonPath('data.status', 'in_progress');
    }

    public function test_free_session_exercises_and_sets_are_idempotent_and_validated(): void
    {
        $user = User::factory()->create();
        $exercise = Exercise::factory()->for($user)->create();
        $this->actingAs($user);
        $sessionId = $this->postJson('/api/v1/training/sessions', [
            'client_request_id' => (string) Str::uuid(),
        ])->assertCreated()->json('data.id');

        $exerciseKey = (string) Str::uuid();
        $response = $this->postJson('/api/v1/training/sessions/'.$sessionId.'/exercises', [
            'exercise_id' => $exercise->id,
            'client_request_id' => $exerciseKey,
        ])->assertCreated()->assertJsonCount(1, 'data.workout_exercises')->assertJsonCount(1, 'data.workout_exercises.0.sets');
        $workoutExerciseId = $response->json('data.workout_exercises.0.id');
        $this->postJson('/api/v1/training/sessions/'.$sessionId.'/exercises', [
            'exercise_id' => $exercise->id,
            'client_request_id' => $exerciseKey,
        ])->assertOk()->assertJsonCount(1, 'data.workout_exercises');

        $setKey = (string) Str::uuid();
        $payload = ['client_request_id' => $setKey, 'set_type' => 'warmup'];
        $this->postJson('/api/v1/training/workout-exercises/'.$workoutExerciseId.'/sets', $payload)
            ->assertCreated()->assertJsonCount(2, 'data.workout_exercises.0.sets');
        $this->postJson('/api/v1/training/workout-exercises/'.$workoutExerciseId.'/sets', $payload)
            ->assertOk()->assertJsonCount(2, 'data.workout_exercises.0.sets');

        $setId = WorkoutSet::where('client_request_id', $setKey)->value('id');
        $this->patchJson('/api/v1/training/workout-sets/'.$setId, [
            'is_completed' => true,
            'effort_type' => 'rir',
            'effort_value' => 9,
        ])->assertUnprocessable()->assertJsonValidationErrors(['repetitions', 'effort_value']);
        $this->postJson('/api/v1/training/sessions/'.$sessionId.'/complete')
            ->assertUnprocessable()->assertJsonValidationErrors('sets');
    }

    public function test_sessions_and_nested_resources_are_private(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $foreignExercise = Exercise::factory()->for($owner)->create();
        $foreignPlan = TrainingPlan::factory()->for($owner)->create();
        $foreignDay = TrainingDay::factory()->for($foreignPlan, 'plan')->create();
        $session = WorkoutSession::factory()->for($owner)->create();
        $workoutExercise = WorkoutExercise::factory()->for($session, 'session')->create();
        $set = WorkoutSet::factory()->for($workoutExercise)->create();
        $this->actingAs($other);

        $this->getJson('/api/v1/training/sessions')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/training/sessions/'.$session->id)->assertForbidden();
        $this->postJson('/api/v1/training/sessions', [
            'client_request_id' => (string) Str::uuid(),
            'training_day_id' => $foreignDay->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('training_day_id');
        $ownSession = WorkoutSession::factory()->for($other)->create();
        $this->postJson('/api/v1/training/sessions/'.$ownSession->id.'/exercises', [
            'client_request_id' => (string) Str::uuid(),
            'exercise_id' => $foreignExercise->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('exercise_id');
        $this->patchJson('/api/v1/training/workout-exercises/'.$workoutExercise->id, ['notes' => 'Ajeno'])->assertForbidden();
        $this->patchJson('/api/v1/training/workout-sets/'.$set->id, ['repetitions' => 8])->assertForbidden();
    }

    public function test_deleting_library_exercise_keeps_workout_snapshot(): void
    {
        $user = User::factory()->create();
        $exercise = Exercise::factory()->for($user)->create(['name' => 'Snapshot permanente']);
        $session = WorkoutSession::factory()->for($user)->create();
        $workoutExercise = WorkoutExercise::factory()->for($session, 'session')->for($exercise)->create([
            'name' => $exercise->name,
        ]);
        $this->actingAs($user);

        $this->deleteJson('/api/v1/training/exercises/'.$exercise->id)->assertNoContent();
        $this->assertDatabaseHas('workout_exercises', [
            'id' => $workoutExercise->id,
            'exercise_id' => null,
            'name' => 'Snapshot permanente',
        ]);
    }
}
