<?php

namespace Tests\Feature;

use App\Models\NutritionMealSummary;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisplayPreferencesTest extends TestCase
{
    use RefreshDatabase;

    private function meal(User $user, string $name, string $date = '2026-01-15'): NutritionMealSummary
    {
        return $user->nutritionMealSummaries()->create([
            'meal_name' => $name, 'consumed_on' => $date, 'meal_type' => 'breakfast',
            'source_key' => hash('sha256', $date.$name), 'energy_kcal' => 300,
        ]);
    }

    public function test_date_preference_is_validated_persisted_and_does_not_change_iso_data(): void
    {
        $user = User::factory()->create();
        $user->profile()->create([]);
        $this->actingAs($user)->getJson('/api/v1/me')->assertOk()
            ->assertJsonPath('data.profile.date_format', 'DD/MM/YYYY');
        $this->patchJson('/api/v1/me/profile', ['date_format' => 'MM/DD/YYYY', 'birth_date' => '1990-05-20'])
            ->assertOk()->assertJsonPath('data.profile.date_format', 'MM/DD/YYYY')
            ->assertJsonPath('data.profile.birth_date', '1990-05-20');
        $this->getJson('/api/v1/me')->assertJsonPath('data.profile.date_format', 'MM/DD/YYYY');
        $this->patchJson('/api/v1/me/profile', ['date_format' => 'YYYY-MM-DD'])
            ->assertUnprocessable()->assertJsonValidationErrors('date_format');
        $this->assertDatabaseHas('user_profiles', ['user_id' => $user->id, 'date_format' => 'MM/DD/YYYY']);
    }

    public function test_imported_meal_aliases_are_private_and_preserve_source_names_and_values(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $owner->profile()->create([]);
        $other->profile()->create([]);
        $meal = $this->meal($owner, 'Meal 1');
        $this->meal($owner, 'Meal 1', '2026-01-16');
        $this->meal($other, 'Private meal');
        $this->actingAs($owner)->getJson('/api/v1/me/imported-meal-names')->assertOk()->assertExactJson(['data' => ['Meal 1']]);
        $this->patchJson('/api/v1/me/profile', ['imported_meal_names' => ['Private meal' => 'Ajena']])
            ->assertUnprocessable()->assertJsonValidationErrors('imported_meal_names');
        $this->patchJson('/api/v1/me/profile', ['imported_meal_names' => ['Meal 1' => '  Mi desayuno  ']])
            ->assertOk()->assertJsonPath('data.profile.imported_meal_names.Meal 1', 'Mi desayuno');
        $this->getJson('/api/v1/nutrition/daily?date=2026-01-15')->assertOk()
            ->assertJsonPath('data.imported_meals.0.meal_name', 'Mi desayuno')
            ->assertJsonPath('data.imported_meals.0.original_meal_name', 'Meal 1')
            ->assertJsonPath('data.nutrition_totals.energy_kcal', 300);
        $this->assertDatabaseHas('nutrition_meal_summaries', ['id' => $meal->id, 'meal_name' => 'Meal 1', 'energy_kcal' => 300, 'source_key' => $meal->source_key]);
        $this->patchJson('/api/v1/me/profile', ['imported_meal_names' => ['Meal 1' => ' ']])->assertOk();
        $this->getJson('/api/v1/nutrition/daily?date=2026-01-15')->assertJsonPath('data.imported_meals.0.meal_name', 'Meal 1');
        $this->actingAs($other)->getJson('/api/v1/me/imported-meal-names')->assertExactJson(['data' => ['Private meal']]);
        $this->getJson('/api/v1/me')->assertJsonPath('data.profile.imported_meal_names', []);
        $this->getJson('/api/v1/nutrition/daily?date=2026-01-15')->assertJsonPath('data.imported_meals.0.meal_name', 'Private meal');
    }

    public function test_meal_aliases_require_authentication_and_valid_strings(): void
    {
        $this->getJson('/api/v1/me/imported-meal-names')->assertUnauthorized();
        $user = User::factory()->create();
        $this->meal($user, 'Desayuno');
        $this->actingAs($user);
        foreach ([str_repeat('a', 151), ['invalid'], 25] as $invalid) {
            $this->patchJson('/api/v1/me/profile', ['imported_meal_names' => ['Desayuno' => $invalid]])
                ->assertUnprocessable();
        }
    }
}
