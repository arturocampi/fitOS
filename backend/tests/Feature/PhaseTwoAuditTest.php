<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\Food;
use App\Models\FoodIntake;
use App\Models\FoodIntakeItem;
use App\Models\MealTemplate;
use App\Models\MealTemplateItem;
use App\Models\NutritionTarget;
use App\Models\PlannedExercise;
use App\Models\TrainingDay;
use App\Models\TrainingPlan;
use App\Models\User;
use App\Models\WorkoutExercise;
use App\Models\WorkoutSession;
use App\Models\WorkoutSet;
use App\Services\NutritionTargetService;
use App\Services\WorkoutSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PhaseTwoAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_workout_offsets_are_normalized_and_unzoned_dates_are_rejected(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $id = $this->postJson('/api/v1/training/sessions', ['client_request_id' => (string) Str::uuid(), 'started_at' => '2026-01-15T10:00:00+01:00'])
            ->assertCreated()->assertJsonPath('data.started_at', '2026-01-15T09:00:00.000000Z')->json('data.id');
        $this->patchJson('/api/v1/training/sessions/'.$id, ['started_at' => '2026-07-15T10:00:00+02:00'])
            ->assertOk()->assertJsonPath('data.started_at', '2026-07-15T08:00:00.000000Z');
        foreach (['2026-01-15', '2026-01-15T10:00:00', '1899-12-31T10:00:00Z'] as $invalid) {
            $this->patchJson('/api/v1/training/sessions/'.$id, ['started_at' => $invalid])->assertUnprocessable();
        }
    }

    public static function closedMutations(): array
    {
        return array_map(fn ($method) => [$method], ['createSet', 'deleteSet', 'updateSet', 'updateExercise', 'deleteExercise', 'updateSession', 'addExercise']);
    }

    #[DataProvider('closedMutations')]
    public function test_closed_workouts_reject_changes_even_from_stale_loaded_models(string $method): void
    {
        $session = WorkoutSession::factory()->create();
        $exercise = WorkoutExercise::factory()->for($session, 'session')->create();
        $set = WorkoutSet::factory()->for($exercise, 'workoutExercise')->create();
        $set->load('workoutExercise.session');
        $exercise->load('session');
        WorkoutSession::whereKey($session->id)->update(['status' => 'cancelled', 'ended_at' => now()]);
        $service = app(WorkoutSessionService::class);
        $this->expectException(ValidationException::class);
        match ($method) {
            'createSet' => $service->createSet($exercise, ['client_request_id' => (string) Str::uuid(), 'set_type' => 'working']),
            'deleteSet' => $service->deleteSet($set),
            'updateSet' => $service->updateSet($set, ['repetitions' => 10]),
            'updateExercise' => $service->updateExercise($exercise, ['notes' => 'No debe guardarse']),
            'deleteExercise' => $service->deleteExercise($exercise),
            'updateSession' => $service->updateSession($session, ['notes' => 'No debe guardarse']),
            'addExercise' => $service->addExercise($session, Exercise::factory()->for($session->user)->create(), ['client_request_id' => (string) Str::uuid()]),
        };
    }

    public function test_targets_validate_against_fresh_state_instead_of_stale_request_models(): void
    {
        $target = NutritionTarget::factory()->create(['starts_on' => '2026-01-01', 'ends_on' => '2026-01-31']);
        NutritionTarget::whereKey($target->id)->update(['starts_on' => '2026-01-20']);
        try {
            app(NutritionTargetService::class)->update($target, ['ends_on' => '2026-01-10']);
            $this->fail('El intervalo inválido no debe guardarse.');
        } catch (ValidationException) {
            $this->assertSame('2026-01-31', $target->fresh()->ends_on->format('Y-m-d'));
        }
    }

    public function test_workout_retry_identifiers_cannot_be_reassigned_by_patch(): void
    {
        $user = User::factory()->create();
        $session = WorkoutSession::factory()->for($user)->create();
        $exercise = WorkoutExercise::factory()->for($session, 'session')->create(['client_request_id' => (string) Str::uuid()]);
        $set = WorkoutSet::factory()->for($exercise, 'workoutExercise')->create(['client_request_id' => (string) Str::uuid()]);
        $this->actingAs($user);
        $this->patchJson('/api/v1/training/workout-exercises/'.$exercise->id, ['client_request_id' => (string) Str::uuid()])->assertUnprocessable();
        $this->patchJson('/api/v1/training/workout-sets/'.$set->id, ['client_request_id' => (string) Str::uuid()])->assertUnprocessable();
        $this->assertSame($set->client_request_id, $set->fresh()->client_request_id);
    }

    public function test_nested_lists_and_analytics_have_bounded_query_counts(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $food = Food::factory()->for($user)->create();
        $exercise = Exercise::factory()->for($user)->create();
        $add = function (int $count) use ($user, $food, $exercise) {
            for ($i = 0; $i < $count; $i++) {
                $plan = TrainingPlan::factory()->for($user)->create();
                $day = TrainingDay::factory()->for($plan, 'plan')->create();
                PlannedExercise::factory()->for($day, 'day')->for($exercise)->create();
                $meal = MealTemplate::factory()->for($user)->create();
                MealTemplateItem::factory()->for($meal, 'meal')->for($food)->create();
                $intake = FoodIntake::factory()->for($user)->create();
                FoodIntakeItem::factory()->for($intake, 'intake')->create();
                $session = WorkoutSession::factory()->for($user)->create(['status' => 'completed']);
                $row = WorkoutExercise::factory()->for($session, 'session')->create();
                WorkoutSet::factory()->for($row, 'workoutExercise')->create(['is_completed' => true, 'repetitions' => 10, 'load_kg' => 20]);
            }
        };
        $measure = function (string $path): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            try {
                $this->getJson('/api/v1/'.$path)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Content-Type-Options', 'nosniff');
                return count(DB::getQueryLog());
            } finally {
                DB::disableQueryLog();
            }
        };
        $add(1);
        $paths = ['training/plans', 'nutrition/meals', 'nutrition/intakes', 'training/analytics', 'training/records'];
        $before = array_map($measure, $paths);
        $add(8);
        foreach ($paths as $index => $path) {
            $this->assertLessThanOrEqual($before[$index] + 1, $measure($path), 'Posible N+1 en '.$path);
        }
    }
}
