<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\TrainingDay;
use App\Models\TrainingPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrainingPlansTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_routine_crud_order_and_targets(): void
    {
        $user = User::factory()->create();
        $exercises = Exercise::factory()->for($user)->count(2)->sequence(
            ['name' => 'Sentadilla'],
            ['name' => 'Peso muerto'],
        )->create();
        $this->actingAs($user);

        $planId = $this->postJson('/api/v1/training/plans', [
            'name' => 'Fuerza', 'description' => 'Tres días', 'status' => 'active',
        ])->assertCreated()->assertJsonPath('data.days', [])->json('data.id');

        $first = $this->postJson("/api/v1/training/plans/{$planId}/days", ['name' => 'Día A'])
            ->assertCreated()->json('data.days.0.id');
        $second = $this->postJson("/api/v1/training/plans/{$planId}/days", ['name' => 'Día B'])
            ->assertCreated()->json('data.days.1.id');

        $payload = [
            'exercise_id' => $exercises[0]->id,
            'target_sets' => 4,
            'target_reps_min' => 6,
            'target_reps_max' => 8,
            'target_load_kg' => 82.5,
            'effort_type' => 'rir',
            'target_effort' => 2,
            'rest_seconds' => 120,
        ];
        $plannedId = $this->postJson("/api/v1/training/days/{$first}/exercises", $payload)
            ->assertCreated()
            ->assertJsonPath('data.days.0.planned_exercises.0.target_sets', 4)
            ->assertJsonPath('data.days.0.planned_exercises.0.target_load_kg', 82.5)
            ->json('data.days.0.planned_exercises.0.id');
        $secondExerciseId = $this->postJson("/api/v1/training/days/{$first}/exercises", [
            ...$payload, 'exercise_id' => $exercises[1]->id,
        ])->assertCreated()->json('data.days.0.planned_exercises.1.id');

        $this->putJson("/api/v1/training/days/{$first}/exercises/reorder", [
            'ids' => [$secondExerciseId, $plannedId],
        ])->assertOk()->assertJsonPath('data.days.0.planned_exercises.0.id', $secondExerciseId);
        $this->putJson("/api/v1/training/plans/{$planId}/days/reorder", ['ids' => [$second, $first]])
            ->assertOk()->assertJsonPath('data.days.0.id', $second);

        $this->getJson("/api/v1/training/plans/{$planId}")
            ->assertOk()->assertJsonPath('data.days.1.planned_exercises.0.id', $secondExerciseId);
        $this->deleteJson('/api/v1/training/exercises/'.$exercises[0]->id)
            ->assertUnprocessable()->assertJsonValidationErrors('exercise');
    }

    public function test_routine_validation_and_cross_user_access_are_rejected(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $plan = TrainingPlan::factory()->for($owner)->create();
        $day = TrainingDay::factory()->for($plan, 'plan')->create();
        $foreignExercise = Exercise::factory()->for($owner)->create();
        $this->actingAs($other);

        $this->getJson('/api/v1/training/plans/'.$plan->id)->assertForbidden();
        $this->patchJson('/api/v1/training/days/'.$day->id, ['name' => 'Ajeno'])->assertForbidden();
        $this->postJson('/api/v1/training/days/'.$day->id.'/exercises', [
            'exercise_id' => $foreignExercise->id,
            'target_sets' => 0,
            'target_reps_min' => 12,
            'target_reps_max' => 8,
            'effort_type' => 'rir',
            'target_effort' => 9,
        ])->assertForbidden();

        $ownPlan = TrainingPlan::factory()->for($other)->create();
        $ownDay = TrainingDay::factory()->for($ownPlan, 'plan')->create();
        $this->postJson('/api/v1/training/days/'.$ownDay->id.'/exercises', [
            'exercise_id' => $foreignExercise->id,
            'target_sets' => 0,
            'target_reps_min' => 12,
            'target_reps_max' => 8,
            'effort_type' => 'rir',
            'target_effort' => 9,
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'exercise_id', 'target_sets', 'target_reps_max', 'target_effort',
        ]);
        $this->putJson('/api/v1/training/plans/'.$ownPlan->id.'/days/reorder', ['ids' => [$ownDay->id, $day->id]])
            ->assertUnprocessable()->assertJsonValidationErrors('ids');
    }

    public function test_profile_accepts_imperial_and_optional_personal_fields(): void
    {
        $this->actingAs(User::factory()->create());

        $this->patchJson('/api/v1/me/profile', [
            'height_cm' => 180.34,
            'birth_date' => '1990-05-20',
            'sex_at_birth' => 'prefer_not_to_say',
            'unit_system' => 'imperial',
        ])->assertOk()
            ->assertJsonPath('data.profile.birth_date', '1990-05-20')
            ->assertJsonPath('data.profile.unit_system', 'imperial');

        $this->patchJson('/api/v1/me/profile', ['birth_date' => '2099-01-01', 'unit_system' => 'unknown'])
            ->assertUnprocessable()->assertJsonValidationErrors(['birth_date', 'unit_system']);
    }
}
