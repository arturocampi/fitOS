<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\FoodServing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoodLibraryTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return [...[
            'name' => 'Yogur natural',
            'brand' => 'Marca local',
            'energy_kcal' => 250,
            'protein_g' => 10,
            'carbohydrates_g' => 20,
            'fat_g' => 10,
            'fiber_g' => 5,
        ], ...$overrides];
    }

    public function test_food_crud_filters_pagination_and_energy_comparison(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $id = $this->postJson('/api/v1/nutrition/foods', $this->payload())
            ->assertCreated()
            ->assertJsonMissingPath('data.user_id')
            ->assertJsonPath('data.nutrition_per_100g.energy_kcal', 250)
            ->assertJsonPath('data.energy_comparison.estimated_from_macros_kcal', 220)
            ->assertJsonPath('data.energy_comparison.difference_kcal', 30)
            ->assertJsonPath('data.energy_comparison.kind', 'estimated')
            ->assertJsonPath('data.data_complete', true)
            ->json('data.id');

        $incompleteId = $this->postJson('/api/v1/nutrition/foods', [
            'name' => 'Agua con gas',
            'brand' => null,
            'energy_kcal' => 0,
        ])->assertCreated()
            ->assertJsonPath('data.nutrition_per_100g.energy_kcal', 0)
            ->assertJsonPath('data.nutrition_per_100g.protein_g', null)
            ->assertJsonPath('data.energy_comparison.estimated_from_macros_kcal', null)
            ->assertJsonPath('data.data_complete', false)
            ->json('data.id');

        $this->getJson('/api/v1/nutrition/foods?per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/nutrition/foods?q=MARCA%20LOCAL&data_status=complete')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $id);
        $this->getJson('/api/v1/nutrition/foods?data_status=incomplete')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $incompleteId);

        $this->getJson('/api/v1/nutrition/foods/'.$id)->assertOk();
        $this->patchJson('/api/v1/nutrition/foods/'.$id, [
            'name' => 'Yogur natural revisado',
            'fiber_g' => null,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Yogur natural revisado')
            ->assertJsonPath('data.nutrition_per_100g.fiber_g', null)
            ->assertJsonPath('data.energy_comparison.estimated_from_macros_kcal', null);

        $this->deleteJson('/api/v1/nutrition/foods/'.$incompleteId)->assertNoContent();
        $this->assertDatabaseMissing('foods', ['id' => $incompleteId]);
    }

    public function test_servings_are_nested_and_recalculated_from_current_food_values(): void
    {
        $user = User::factory()->create();
        $food = Food::factory()->for($user)->create($this->payload());
        $this->actingAs($user);

        $servingId = $this->postJson('/api/v1/nutrition/foods/'.$food->id.'/servings', [
            'name' => 'Vaso pequeño',
            'grams' => 30.125,
        ])->assertCreated()
            ->assertJsonPath('data.grams', 30.125)
            ->assertJsonPath('data.nutrition.energy_kcal', 75.31)
            ->assertJsonPath('data.nutrition.protein_g', 3.013)
            ->json('data.id');

        $this->getJson('/api/v1/nutrition/foods/'.$food->id)
            ->assertOk()
            ->assertJsonPath('data.servings.0.id', $servingId)
            ->assertJsonPath('data.servings.0.nutrition.carbohydrates_g', 6.025);

        $this->patchJson('/api/v1/nutrition/foods/'.$food->id, [
            'energy_kcal' => 300,
            'protein_g' => 12,
        ])->assertOk()
            ->assertJsonPath('data.servings.0.nutrition.energy_kcal', 90.38)
            ->assertJsonPath('data.servings.0.nutrition.protein_g', 3.615);

        $this->patchJson('/api/v1/nutrition/food-servings/'.$servingId, [
            'name' => 'Vaso',
            'grams' => 50,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Vaso')
            ->assertJsonPath('data.nutrition.energy_kcal', 150);

        $this->deleteJson('/api/v1/nutrition/food-servings/'.$servingId)->assertNoContent();
        $this->assertDatabaseMissing('food_servings', ['id' => $servingId]);
    }

    public function test_food_and_serving_validation_preserves_optional_values_and_limits(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $foodId = $this->postJson('/api/v1/nutrition/foods', $this->payload())
            ->assertCreated()->json('data.id');
        $this->postJson('/api/v1/nutrition/foods', $this->payload([
            'name' => ' yogur NATURAL ',
            'brand' => 'marca LOCAL',
        ]))->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson('/api/v1/nutrition/foods', $this->payload([
            'name' => 'Yogur natural',
            'brand' => 'Otra marca',
        ]))->assertCreated();
        $this->postJson('/api/v1/nutrition/foods', [
            'name' => '',
            'energy_kcal' => 10000.01,
            'protein_g' => 100.001,
            'carbohydrates_g' => -1,
            'fat_g' => 1.2345,
            'fiber_g' => 101,
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'name',
            'energy_kcal',
            'protein_g',
            'carbohydrates_g',
            'fat_g',
            'fiber_g',
        ]);
        $this->getJson('/api/v1/nutrition/foods?data_status=invalid&per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['data_status', 'per_page']);

        $this->postJson('/api/v1/nutrition/foods/'.$foodId.'/servings', [
            'name' => 'Ración',
            'grams' => 0,
        ])->assertUnprocessable()->assertJsonValidationErrors('grams');
        $this->postJson('/api/v1/nutrition/foods/'.$foodId.'/servings', [
            'name' => 'Ración',
            'grams' => 20,
        ])->assertCreated();
        $this->postJson('/api/v1/nutrition/foods/'.$foodId.'/servings', [
            'name' => 'rACIÓN',
            'grams' => 25,
        ])->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_foods_and_servings_are_isolated_between_users(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $food = Food::factory()->for($owner)->create();
        $serving = FoodServing::factory()->for($food)->create();

        $this->actingAs($other);
        $this->getJson('/api/v1/nutrition/foods')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/nutrition/foods/'.$food->id)->assertForbidden();
        $this->patchJson('/api/v1/nutrition/foods/'.$food->id, ['name' => 'Ajeno'])->assertForbidden();
        $this->deleteJson('/api/v1/nutrition/foods/'.$food->id)->assertForbidden();
        $this->postJson('/api/v1/nutrition/foods/'.$food->id.'/servings', [
            'name' => 'Ajena',
            'grams' => 30,
        ])->assertForbidden();
        $this->patchJson('/api/v1/nutrition/food-servings/'.$serving->id, ['grams' => 40])
            ->assertForbidden();
        $this->deleteJson('/api/v1/nutrition/food-servings/'.$serving->id)->assertForbidden();

        $this->postJson('/api/v1/nutrition/foods', [
            ...$this->payload(['name' => 'Propio']),
            'user_id' => $owner->id,
        ])->assertCreated();
        $this->assertSame(1, $other->foods()->count());
        $this->assertSame(1, $owner->foods()->count());
    }

    public function test_anonymous_user_cannot_access_foods(): void
    {
        $this->getJson('/api/v1/nutrition/foods')->assertUnauthorized();
        $this->postJson('/api/v1/nutrition/foods', $this->payload())->assertUnauthorized();
    }
}
