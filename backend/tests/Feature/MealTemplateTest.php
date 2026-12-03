<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\FoodServing;
use App\Models\MealTemplate;
use App\Models\MealTemplateItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MealTemplateTest extends TestCase
{
    use RefreshDatabase;

    private function completeFood(User $user, array $overrides = []): Food
    {
        return Food::factory()->for($user)->create([...[
            'energy_kcal' => 200,
            'protein_g' => 10,
            'carbohydrates_g' => 20,
            'fat_g' => 5,
            'fiber_g' => 2,
        ], ...$overrides]);
    }

    public function test_meal_crud_search_and_pagination_are_private(): void
    {
        $user = User::factory()->create();
        MealTemplate::factory()->for(User::factory())->create(['name' => 'Comida ajena']);
        $this->actingAs($user);

        $id = $this->postJson('/api/v1/nutrition/meals', [
            'name' => ' Desayuno habitual ',
            'notes' => ' Antes de entrenar ',
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Desayuno habitual')
            ->assertJsonPath('data.notes', 'Antes de entrenar')
            ->assertJsonPath('data.data_complete', false)
            ->assertJsonPath('data.nutrition_totals.energy_kcal', null)
            ->assertJsonCount(0, 'data.items')
            ->assertJsonMissingPath('data.user_id')
            ->json('data.id');

        $this->postJson('/api/v1/nutrition/meals', ['name' => 'desayuno HABITUAL'])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->getJson('/api/v1/nutrition/meals?q=ENTRENAR&per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $id);
        $this->getJson('/api/v1/nutrition/meals/'.$id)->assertOk();
        $this->patchJson('/api/v1/nutrition/meals/'.$id, [
            'name' => 'Desayuno de diario',
            'notes' => '',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Desayuno de diario')
            ->assertJsonPath('data.notes', null);
        $this->deleteJson('/api/v1/nutrition/meals/'.$id)->assertNoContent();
        $this->assertDatabaseMissing('meal_templates', ['id' => $id]);
    }

    public function test_items_use_saved_grams_and_totals_recalculate_from_current_food_values(): void
    {
        $user = User::factory()->create();
        $food = $this->completeFood($user);
        $serving = FoodServing::factory()->for($food)->create(['name' => 'Bol', 'grams' => 125]);
        $meal = MealTemplate::factory()->for($user)->create();
        $this->actingAs($user);

        $itemId = $this->postJson('/api/v1/nutrition/meals/'.$meal->id.'/items', [
            'food_id' => $food->id,
            'food_serving_id' => $serving->id,
            'grams' => 150,
        ])->assertCreated()
            ->assertJsonPath('data.items.0.grams', 150)
            ->assertJsonPath('data.items.0.serving.id', $serving->id)
            ->assertJsonPath('data.items.0.nutrition.energy_kcal', 300)
            ->assertJsonPath('data.nutrition_totals.protein_g', 15)
            ->assertJsonPath('data.data_complete', true)
            ->json('data.items.0.id');

        $this->patchJson('/api/v1/nutrition/food-servings/'.$serving->id, ['grams' => 200])
            ->assertOk();
        $this->getJson('/api/v1/nutrition/meals/'.$meal->id)
            ->assertOk()
            ->assertJsonPath('data.items.0.grams', 150)
            ->assertJsonPath('data.items.0.serving.grams', 200)
            ->assertJsonPath('data.nutrition_totals.energy_kcal', 300);

        $this->patchJson('/api/v1/nutrition/foods/'.$food->id, [
            'energy_kcal' => 240,
            'protein_g' => 12,
        ])->assertOk();
        $this->getJson('/api/v1/nutrition/meals/'.$meal->id)
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $itemId)
            ->assertJsonPath('data.nutrition_totals.energy_kcal', 360)
            ->assertJsonPath('data.nutrition_totals.protein_g', 18);
    }

    public function test_unknown_nutrients_remain_unknown_in_meal_totals_and_zero_is_preserved(): void
    {
        $user = User::factory()->create();
        $complete = $this->completeFood($user);
        $incomplete = Food::factory()->for($user)->create([
            'energy_kcal' => 0,
            'protein_g' => null,
            'carbohydrates_g' => 0,
            'fat_g' => 0,
            'fiber_g' => null,
        ]);
        $meal = MealTemplate::factory()->for($user)->create();
        $this->actingAs($user);

        $this->postJson('/api/v1/nutrition/meals/'.$meal->id.'/items', [
            'food_id' => $complete->id,
            'grams' => 100,
        ])->assertCreated();
        $this->postJson('/api/v1/nutrition/meals/'.$meal->id.'/items', [
            'food_id' => $incomplete->id,
            'grams' => 50,
        ])->assertCreated()
            ->assertJsonPath('data.nutrition_totals.energy_kcal', 200)
            ->assertJsonPath('data.nutrition_totals.carbohydrates_g', 20)
            ->assertJsonPath('data.nutrition_totals.protein_g', null)
            ->assertJsonPath('data.nutrition_totals.fiber_g', null)
            ->assertJsonPath('data.nutrition_completeness.energy_kcal', true)
            ->assertJsonPath('data.nutrition_completeness.protein_g', false)
            ->assertJsonPath('data.data_complete', false);
    }

    public function test_item_validation_reorder_delete_and_food_references_are_safe(): void
    {
        $user = User::factory()->create();
        $meal = MealTemplate::factory()->for($user)->create();
        $firstFood = $this->completeFood($user, ['name' => 'Primero']);
        $secondFood = $this->completeFood($user, ['name' => 'Segundo']);
        $otherFood = $this->completeFood(User::factory()->create(), ['name' => 'Ajeno']);
        $wrongServing = FoodServing::factory()->for($secondFood)->create();
        $this->actingAs($user);

        $this->postJson('/api/v1/nutrition/meals/'.$meal->id.'/items', [
            'food_id' => $otherFood->id,
            'grams' => 100,
        ])->assertUnprocessable()->assertJsonValidationErrors('food_id');
        $this->postJson('/api/v1/nutrition/meals/'.$meal->id.'/items', [
            'food_id' => $firstFood->id,
            'food_serving_id' => $wrongServing->id,
            'grams' => 100,
        ])->assertUnprocessable()->assertJsonValidationErrors('food_serving_id');

        $firstId = $this->postJson('/api/v1/nutrition/meals/'.$meal->id.'/items', [
            'food_id' => $firstFood->id,
            'grams' => 100,
        ])->assertCreated()->json('data.items.0.id');
        $secondId = $this->postJson('/api/v1/nutrition/meals/'.$meal->id.'/items', [
            'food_id' => $secondFood->id,
            'grams' => 50,
        ])->assertCreated()->json('data.items.1.id');

        $this->putJson('/api/v1/nutrition/meals/'.$meal->id.'/items/reorder', [
            'ids' => [$secondId, $firstId],
        ])->assertOk()
            ->assertJsonPath('data.items.0.id', $secondId)
            ->assertJsonPath('data.items.0.position', 1);
        $this->putJson('/api/v1/nutrition/meals/'.$meal->id.'/items/reorder', [
            'ids' => [$secondId, $secondId],
        ])->assertUnprocessable()->assertJsonValidationErrors('ids.1');

        $this->deleteJson('/api/v1/nutrition/foods/'.$firstFood->id)
            ->assertUnprocessable()->assertJsonValidationErrors('food');
        $this->deleteJson('/api/v1/nutrition/meal-items/'.$secondId)
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $firstId)
            ->assertJsonPath('data.items.0.position', 1);
    }

    public function test_deleting_a_serving_keeps_the_item_grams_and_clears_only_the_reference(): void
    {
        $user = User::factory()->create();
        $food = $this->completeFood($user);
        $serving = FoodServing::factory()->for($food)->create(['grams' => 75]);
        $meal = MealTemplate::factory()->for($user)->create();
        MealTemplateItem::factory()->for($meal, 'meal')->for($food)->create([
            'food_serving_id' => $serving->id,
            'grams' => 90,
        ]);
        $this->actingAs($user);

        $this->deleteJson('/api/v1/nutrition/food-servings/'.$serving->id)->assertNoContent();
        $this->getJson('/api/v1/nutrition/meals/'.$meal->id)
            ->assertOk()
            ->assertJsonPath('data.items.0.serving', null)
            ->assertJsonPath('data.items.0.grams', 90);
    }

    public function test_meals_items_and_reorder_are_isolated_between_users(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $meal = MealTemplate::factory()->for($owner)->create();
        $food = $this->completeFood($owner);
        $item = MealTemplateItem::factory()->for($meal, 'meal')->for($food)->create();
        $this->actingAs($other);

        $this->getJson('/api/v1/nutrition/meals')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/nutrition/meals/'.$meal->id)->assertForbidden();
        $this->patchJson('/api/v1/nutrition/meals/'.$meal->id, ['name' => 'Ajena'])->assertForbidden();
        $this->deleteJson('/api/v1/nutrition/meals/'.$meal->id)->assertForbidden();
        $this->postJson('/api/v1/nutrition/meals/'.$meal->id.'/items', [
            'food_id' => $food->id,
            'grams' => 20,
        ])->assertForbidden();
        $this->patchJson('/api/v1/nutrition/meal-items/'.$item->id, ['grams' => 20])->assertForbidden();
        $this->deleteJson('/api/v1/nutrition/meal-items/'.$item->id)->assertForbidden();
        $this->putJson('/api/v1/nutrition/meals/'.$meal->id.'/items/reorder', [
            'ids' => [$item->id],
        ])->assertForbidden();
    }

    public function test_anonymous_user_cannot_access_meals(): void
    {
        $this->getJson('/api/v1/nutrition/meals')->assertUnauthorized();
        $this->postJson('/api/v1/nutrition/meals', ['name' => 'Comida'])->assertUnauthorized();
    }
}
