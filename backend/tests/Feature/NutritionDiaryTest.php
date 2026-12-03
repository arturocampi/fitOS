<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\FoodIntake;
use App\Models\FoodIntakeItem;
use App\Models\MealTemplate;
use App\Models\MealTemplateItem;
use App\Models\NutritionTarget;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NutritionDiaryTest extends TestCase
{
    use RefreshDatabase;

    private function food(User $user, array $overrides = []): Food
    {
        return Food::factory()->for($user)->create([...[
            'name' => 'Avena',
            'brand' => 'Local',
            'energy_kcal' => 200,
            'protein_g' => 10,
            'carbohydrates_g' => 20,
            'fat_g' => 5,
            'fiber_g' => 2,
        ], ...$overrides]);
    }

    private function intakePayload(array $overrides = []): array
    {
        return [...[
            'client_request_id' => (string) Str::uuid(),
            'source_type' => 'food',
            'consumed_at' => '2026-03-29T08:00:00+02:00',
            'meal_type' => 'breakfast',
            'grams' => 100,
        ], ...$overrides];
    }

    public function test_target_crud_validation_pagination_and_non_overlapping_periods(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $id = $this->postJson('/api/v1/nutrition/targets', [
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-06-30',
            'energy_kcal' => 2000,
            'protein_g' => 120.125,
        ])->assertCreated()
            ->assertJsonPath('data.starts_on', '2026-01-01')
            ->assertJsonPath('data.targets.energy_kcal', 2000)
            ->assertJsonPath('data.targets.protein_g', 120.125)
            ->assertJsonMissingPath('data.user_id')
            ->json('data.id');

        $this->postJson('/api/v1/nutrition/targets', [
            'starts_on' => '2026-06-30',
            'energy_kcal' => 2200,
        ])->assertUnprocessable()->assertJsonValidationErrors('starts_on');
        $this->postJson('/api/v1/nutrition/targets', [
            'starts_on' => '2026-07-01',
            'fiber_g' => 30,
        ])->assertCreated();
        $this->postJson('/api/v1/nutrition/targets', [
            'starts_on' => '2027-01-01',
        ])->assertUnprocessable()->assertJsonValidationErrors('energy_kcal');
        $this->postJson('/api/v1/nutrition/targets', [
            'starts_on' => '2025-01-02',
            'ends_on' => '2025-01-01',
            'energy_kcal' => 2000,
        ])->assertUnprocessable()->assertJsonValidationErrors('ends_on');

        $this->getJson('/api/v1/nutrition/targets?per_page=1')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/nutrition/targets/'.$id)->assertOk();
        $this->patchJson('/api/v1/nutrition/targets/'.$id, [
            'ends_on' => '2026-05-31',
            'protein_g' => null,
            'fat_g' => 70,
        ])->assertOk()
            ->assertJsonPath('data.ends_on', '2026-05-31')
            ->assertJsonPath('data.targets.protein_g', null)
            ->assertJsonPath('data.targets.fat_g', 70);
        $this->deleteJson('/api/v1/nutrition/targets/'.$id)->assertNoContent();
    }

    public function test_food_intake_is_idempotent_and_keeps_snapshot_after_food_changes_or_deletion(): void
    {
        $user = User::factory()->create();
        $food = $this->food($user);
        $this->actingAs($user);
        $payload = $this->intakePayload(['food_id' => $food->id, 'grams' => 150]);

        $response = $this->postJson('/api/v1/nutrition/intakes', $payload)
            ->assertCreated()
            ->assertJsonPath('data.items.0.name', 'Avena')
            ->assertJsonPath('data.items.0.grams', 150)
            ->assertJsonPath('data.items.0.nutrition.energy_kcal', 300)
            ->assertJsonPath('data.items.0.nutrition_per_100g_snapshot.protein_g', 10);
        $intakeId = $response->json('data.id');

        $this->postJson('/api/v1/nutrition/intakes', $payload)
            ->assertOk()->assertJsonPath('data.id', $intakeId);
        $this->assertSame(1, $user->foodIntakes()->count());

        $this->patchJson('/api/v1/nutrition/foods/'.$food->id, [
            'name' => 'Avena modificada',
            'energy_kcal' => 400,
        ])->assertOk();
        $this->getJson('/api/v1/nutrition/intakes/'.$intakeId)
            ->assertOk()
            ->assertJsonPath('data.items.0.name', 'Avena')
            ->assertJsonPath('data.items.0.nutrition.energy_kcal', 300);

        $this->deleteJson('/api/v1/nutrition/foods/'.$food->id)->assertNoContent();
        $this->getJson('/api/v1/nutrition/intakes/'.$intakeId)
            ->assertOk()
            ->assertJsonPath('data.items.0.food_id', null)
            ->assertJsonPath('data.items.0.name', 'Avena');
    }

    public function test_meal_intake_snapshots_every_item_and_survives_template_changes_and_deletion(): void
    {
        $user = User::factory()->create();
        $first = $this->food($user, ['name' => 'Primero']);
        $second = $this->food($user, ['name' => 'Segundo', 'energy_kcal' => 100]);
        $meal = MealTemplate::factory()->for($user)->create(['name' => 'Comida habitual']);
        MealTemplateItem::factory()->for($meal, 'meal')->for($first)->create(['grams' => 100, 'position' => 1]);
        MealTemplateItem::factory()->for($meal, 'meal')->for($second)->create(['grams' => 50, 'position' => 2]);
        $this->actingAs($user);

        $intakeId = $this->postJson('/api/v1/nutrition/intakes', $this->intakePayload([
            'source_type' => 'meal',
            'meal_template_id' => $meal->id,
            'meal_type' => 'lunch',
        ]))->assertCreated()
            ->assertJsonPath('data.name', 'Comida habitual')
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.items.1.nutrition.energy_kcal', 50)
            ->json('data.id');

        $first->update(['energy_kcal' => 900]);
        $meal->items()->first()->update(['grams' => 300]);
        $meal->delete();
        $this->getJson('/api/v1/nutrition/intakes/'.$intakeId)
            ->assertOk()
            ->assertJsonPath('data.meal_template_id', null)
            ->assertJsonPath('data.items.0.grams', 100)
            ->assertJsonPath('data.items.0.nutrition.energy_kcal', 200);
    }

    public function test_daily_summary_uses_profile_timezone_dst_targets_and_incomplete_values(): void
    {
        $user = User::factory()->create();
        $user->profile()->update(['timezone' => 'Europe/Madrid']);
        $complete = $this->food($user, ['name' => 'Completo']);
        $incomplete = $this->food($user, [
            'name' => 'Incompleto',
            'energy_kcal' => 0,
            'protein_g' => null,
            'carbohydrates_g' => 0,
            'fat_g' => 0,
            'fiber_g' => null,
        ]);
        NutritionTarget::factory()->for($user)->create([
            'starts_on' => '2026-03-01',
            'ends_on' => '2026-03-31',
            'energy_kcal' => 1000,
            'protein_g' => 100,
        ]);
        $this->actingAs($user);

        $this->postJson('/api/v1/nutrition/intakes', $this->intakePayload([
            'food_id' => $complete->id,
            'consumed_at' => '2026-03-28T23:30:00Z',
        ]))->assertCreated();
        $this->postJson('/api/v1/nutrition/intakes', $this->intakePayload([
            'food_id' => $incomplete->id,
            'consumed_at' => '2026-03-29T20:30:00Z',
            'meal_type' => 'dinner',
        ]))->assertCreated();
        $this->postJson('/api/v1/nutrition/intakes', $this->intakePayload([
            'food_id' => $complete->id,
            'consumed_at' => '2026-03-29T22:30:00Z',
        ]))->assertCreated();

        $this->getJson('/api/v1/nutrition/daily?date=2026-03-29')
            ->assertOk()
            ->assertJsonPath('data.timezone', 'Europe/Madrid')
            ->assertJsonCount(2, 'data.intakes')
            ->assertJsonPath('data.nutrition_totals.energy_kcal', 200)
            ->assertJsonPath('data.nutrition_totals.protein_g', null)
            ->assertJsonPath('data.nutrition_completeness.energy_kcal', true)
            ->assertJsonPath('data.nutrition_completeness.protein_g', false)
            ->assertJsonPath('data.data_complete', false)
            ->assertJsonPath('data.target.targets.energy_kcal', 1000)
            ->assertJsonPath('data.comparison.energy_kcal.difference', -800)
            ->assertJsonPath('data.comparison.energy_kcal.percent', 20)
            ->assertJsonPath('data.comparison.protein_g.consumed', null);
    }

    public function test_intake_metadata_and_snapshot_grams_are_editable_without_touching_sources(): void
    {
        $user = User::factory()->create();
        $first = $this->food($user, ['name' => 'Primero']);
        $second = $this->food($user, ['name' => 'Segundo']);
        $this->actingAs($user);
        $intakeId = $this->postJson('/api/v1/nutrition/intakes', $this->intakePayload([
            'food_id' => $first->id,
        ]))->assertCreated()->json('data.id');
        $itemId = FoodIntake::find($intakeId)->items()->first()->id;

        $this->patchJson('/api/v1/nutrition/intakes/'.$intakeId, [
            'name' => 'Desayuno editado',
            'notes' => 'Confirmado manualmente',
            'meal_type' => 'other',
        ])->assertOk()->assertJsonPath('data.name', 'Desayuno editado');
        $this->patchJson('/api/v1/nutrition/intake-items/'.$itemId, ['grams' => 250])
            ->assertOk()
            ->assertJsonPath('data.items.0.grams', 250)
            ->assertJsonPath('data.items.0.nutrition.energy_kcal', 500);
        $secondItem = $this->postJson('/api/v1/nutrition/intakes/'.$intakeId.'/items', [
            'food_id' => $second->id,
            'grams' => 50,
        ])->assertCreated()->json('data.items.1.id');
        $this->deleteJson('/api/v1/nutrition/intake-items/'.$secondItem)
            ->assertOk()->assertJsonCount(1, 'data.items');
        $this->deleteJson('/api/v1/nutrition/intake-items/'.$itemId)
            ->assertUnprocessable()->assertJsonValidationErrors('item');
        $this->assertSame(100.0, (float) $first->fresh()->energy_kcal / 2);
        $this->deleteJson('/api/v1/nutrition/intakes/'.$intakeId)->assertNoContent();
    }

    public function test_targets_intakes_items_and_daily_summary_are_isolated_between_users(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $target = NutritionTarget::factory()->for($owner)->create();
        $intake = FoodIntake::factory()->for($owner)->create();
        $item = FoodIntakeItem::factory()->for($intake, 'intake')->create();
        $food = $this->food($owner);
        $this->actingAs($other);

        $this->getJson('/api/v1/nutrition/targets')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/nutrition/targets/'.$target->id)->assertForbidden();
        $this->patchJson('/api/v1/nutrition/targets/'.$target->id, ['energy_kcal' => 3000])->assertForbidden();
        $this->deleteJson('/api/v1/nutrition/targets/'.$target->id)->assertForbidden();
        $this->getJson('/api/v1/nutrition/intakes')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/nutrition/intakes/'.$intake->id)->assertForbidden();
        $this->patchJson('/api/v1/nutrition/intakes/'.$intake->id, ['name' => 'Ajena'])->assertForbidden();
        $this->deleteJson('/api/v1/nutrition/intakes/'.$intake->id)->assertForbidden();
        $this->postJson('/api/v1/nutrition/intakes/'.$intake->id.'/items', [
            'food_id' => $food->id,
            'grams' => 10,
        ])->assertForbidden();
        $this->patchJson('/api/v1/nutrition/intake-items/'.$item->id, ['grams' => 10])->assertForbidden();
        $this->deleteJson('/api/v1/nutrition/intake-items/'.$item->id)->assertForbidden();
        $this->getJson('/api/v1/nutrition/daily?date=2026-03-29')
            ->assertOk()->assertJsonCount(0, 'data.intakes');
    }

    public function test_intake_sources_and_input_are_validated(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $foreignFood = $this->food($other);
        $emptyMeal = MealTemplate::factory()->for($user)->create();
        $this->actingAs($user);

        $this->postJson('/api/v1/nutrition/intakes', $this->intakePayload([
            'food_id' => $foreignFood->id,
        ]))->assertUnprocessable()->assertJsonValidationErrors('food_id');
        $this->postJson('/api/v1/nutrition/intakes', $this->intakePayload([
            'source_type' => 'meal',
            'meal_template_id' => $emptyMeal->id,
        ]))->assertUnprocessable()->assertJsonValidationErrors('meal_template_id');
        $this->postJson('/api/v1/nutrition/intakes', [
            'source_type' => 'food',
            'consumed_at' => 'not-an-instant',
            'meal_type' => 'invalid',
            'grams' => 0,
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'client_request_id', 'food_id', 'consumed_at', 'meal_type', 'grams',
        ]);
        $this->getJson('/api/v1/nutrition/daily')->assertUnprocessable()->assertJsonValidationErrors('date');

    }

    public function test_anonymous_access_to_nutrition_diary_is_rejected(): void
    {
        $this->getJson('/api/v1/nutrition/intakes')->assertUnauthorized();
        $this->getJson('/api/v1/nutrition/targets')->assertUnauthorized();
        $this->getJson('/api/v1/nutrition/daily?date=2026-03-29')->assertUnauthorized();
    }
}
