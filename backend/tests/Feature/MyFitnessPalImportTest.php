<?php

namespace Tests\Feature;

use App\Models\BodyMeasurement;
use App\Models\Food;
use App\Models\NutritionMealSummary;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class MyFitnessPalImportTest extends TestCase
{
    use RefreshDatabase;

    private function files(string $weight = '2026-03-29,75.2', ?string $nutrition = null): array
    {
        return [
            UploadedFile::fake()->createWithContent('medidas.csv', "Fecha,Peso\r\n".$weight."\r\n"),
            UploadedFile::fake()->createWithContent('nutricion.csv', "Fecha,Comida,Calorías,Grasa (g),Carbohidratos (g),Fibra,Proteínas (g),export_headers.note\r\n".($nutrition ?? '2026-03-29,Desayuno,300.5,8.2,40,0,15.6,Una nota')."\r\n"),
            UploadedFile::fake()->createWithContent('ejercicios.csv', "Fecha,Ejercicio,Tipo,Pasos\r\n2026-03-29,Ajuste,Cardio,3000\r\n"),
        ];
    }

    private function preview(array $files, string $unit = 'kg')
    {
        return $this->post('/api/v1/imports/myfitnesspal/preview', ['files' => $files, 'weight_unit' => $unit], ['Accept' => 'application/json']);
    }

    private function confirm(array $files, string $token, string $unit = 'kg')
    {
        return $this->post('/api/v1/imports/myfitnesspal/confirm', ['files' => $files, 'weight_unit' => $unit, 'preview_token' => $token, 'confirmed' => true], ['Accept' => 'application/json']);
    }

    public function test_preview_writes_nothing_and_confirmation_imports_real_values_without_fabricating_foods_or_time(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $files = $this->files();
        $preview = $this->preview($files)->assertOk()
            ->assertJsonPath('data.counts.new', 2)
            ->assertJsonPath('data.files.2.ignored', true)
            ->assertJsonPath('data.rows.0.weight_kg', 75.2)
            ->assertJsonPath('data.rows.1.nutrition.fiber_g', 0);
        $this->assertDatabaseCount('body_measurements', 0);
        $this->assertDatabaseCount('nutrition_meal_summaries', 0);
        $token = $preview->json('data.preview_token');
        $this->confirm($files, $token)->assertOk()->assertJsonPath('data.imported', 2);
        $this->assertDatabaseCount('foods', 0);
        $this->assertDatabaseCount('food_intakes', 0);
        $this->assertDatabaseCount('food_intake_items', 0);
        $this->assertDatabaseHas('body_measurements', ['user_id' => $user->id, 'weight_kg' => 75.2, 'measured_on' => '2026-03-29', 'source_type' => 'myfitnesspal_csv']);
        $this->getJson('/api/v1/nutrition/daily?date=2026-03-29')->assertOk()
            ->assertJsonCount(1, 'data.imported_meals')
            ->assertJsonPath('data.imported_meals.0.meal_name', 'Desayuno')
            ->assertJsonPath('data.imported_meals.0.notes', 'Una nota')
            ->assertJsonPath('data.nutrition_totals.energy_kcal', 300.5)
            ->assertJsonPath('data.nutrition_totals.fiber_g', 0)
            ->assertJsonMissingPath('data.imported_meals.0.grams');
        $this->patchJson('/api/v1/me/profile', ['imported_meal_names' => ['Desayuno' => 'Mi desayuno']])->assertOk();
        $this->confirm($files, $token)->assertOk()->assertJsonPath('data.imported', 0)->assertJsonPath('data.counts.duplicate', 2);
        $this->assertDatabaseCount('body_measurements', 1);
        $this->assertDatabaseCount('nutrition_meal_summaries', 1);
    }

    public function test_date_only_weights_keep_date_through_timezone_changes_and_editing(): void
    {
        $user = User::factory()->create();
        $user->profile()->create(['timezone' => 'Europe/Madrid']);
        $this->actingAs($user);
        $files = $this->files();
        $token = $this->preview($files)->assertOk()->json('data.preview_token');
        $this->confirm($files, $token)->assertOk();
        $user->profile()->update(['timezone' => 'Pacific/Honolulu']);
        $user->unsetRelation('profile');
        $response = $this->getJson('/api/v1/measurements?from=2026-03-29&to=2026-03-29')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.measurement_date', '2026-03-29')->assertJsonPath('data.0.time_precision', 'date');
        $id = $response->json('data.0.id');
        $this->patchJson('/api/v1/measurements/'.$id, ['weight_kg' => 76, 'source_type' => 'myfitnesspal_csv'])
            ->assertOk()->assertJsonPath('data.measurement_date', '2026-03-29')->assertJsonPath('data.time_precision', 'date');
        $this->patchJson('/api/v1/measurements/'.$id, ['measured_at' => '2026-03-28T08:00:00Z'])->assertUnprocessable();
        $this->getJson('/api/v1/measurements?from=2026-03-28&to=2026-03-28')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/dashboard?from=2026-03-29&to=2026-03-29')->assertOk()
            ->assertJsonPath('data.count', 1)->assertJsonPath('data.latest.time_precision', 'date');
    }

    public function test_bom_english_headers_semicolon_decimal_comma_and_pounds(): void
    {
        $user = User::factory()->create();
        $user->profile()->create(['unit_system' => 'imperial']);
        $this->actingAs($user);
        $files = [
            UploadedFile::fake()->createWithContent('weight.csv', "\xEF\xBB\xBFDate;Weight\n2026-01-01;165,347\n"),
            UploadedFile::fake()->createWithContent('nutrition.csv', "Date;Meal;Calories;Fat (g);Carbohydrates (g);Fiber;Protein (g);Notes\n2026-01-01;Lunch;400,5;0;;;12,5;\"nota; con separador\"\n"),
        ];
        $preview = $this->preview($files, 'lb')->assertOk()
            ->assertJsonPath('data.rows.0.weight_kg', 75)
            ->assertJsonPath('data.rows.1.nutrition.energy_kcal', 400.5)
            ->assertJsonPath('data.rows.1.nutrition.carbohydrates_g', null)
            ->assertJsonPath('data.rows.1.nutrition.fat_g', 0);
        $this->confirm($files, $preview->json('data.preview_token'), 'lb')->assertOk();
        $this->getJson('/api/v1/nutrition/daily?date=2026-01-01')->assertOk()
            ->assertJsonPath('data.nutrition_totals.fat_g', 0)
            ->assertJsonPath('data.nutrition_totals.fiber_g', null)
            ->assertJsonPath('data.nutrition_completeness.fiber_g', false);
    }

    public function test_changed_imports_and_existing_manual_records_are_not_overwritten(): void
    {
        $user = User::factory()->create();
        BodyMeasurement::factory()->for($user)->create(['measured_at' => '2026-03-28T23:30:00Z', 'weight_kg' => 80]);
        $this->actingAs($user);
        $food = Food::factory()->for($user)->create();
        $this->postJson('/api/v1/nutrition/intakes', [
            'client_request_id' => (string) Str::uuid(), 'source_type' => 'food', 'food_id' => $food->id,
            'consumed_at' => '2026-03-29T08:00:00+02:00', 'meal_type' => 'breakfast', 'grams' => 100,
        ])->assertCreated();
        $files = $this->files();
        $this->preview($files)->assertOk()->assertJsonPath('data.counts.conflict', 2)->assertJsonPath('data.counts.new', 0);
        $user->foodIntakes()->delete();
        $user->measurements()->delete();
        $token = $this->preview($files)->assertOk()->json('data.preview_token');
        $this->confirm($files, $token)->assertOk();
        $changed = $this->files('2026-03-29,76', '2026-03-29,Desayuno,500,8.2,40,0,15.6,Una nota');
        $newToken = $this->preview($changed)->assertOk()->assertJsonPath('data.counts.conflict', 2)->json('data.preview_token');
        $this->confirm($changed, $newToken)->assertOk()->assertJsonPath('data.imported', 0);
        $this->assertDatabaseHas('body_measurements', ['weight_kg' => 75.2]);
        $this->assertDatabaseHas('nutrition_meal_summaries', ['energy_kcal' => 300.5]);
    }

    public function test_confirmation_is_bound_to_owner_files_units_timezone_expiry_and_explicit_consent(): void
    {
        $user = User::factory()->create();
        $user->profile()->create(['timezone' => 'Europe/Madrid']);
        $this->actingAs($user);
        $files = $this->files();
        $token = $this->preview($files)->assertOk()->json('data.preview_token');
        $this->post('/api/v1/imports/myfitnesspal/confirm', ['files' => $files, 'weight_unit' => 'kg', 'preview_token' => $token], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->confirm($files, 'invalid')->assertUnprocessable();
        $this->confirm($this->files('2026-03-29,90'), $token)->assertUnprocessable();
        $user->profile()->update(['unit_system' => 'imperial']);
        $user->unsetRelation('profile');
        $this->confirm($files, $token)->assertUnprocessable();
        $user->profile()->update(['unit_system' => 'metric']);
        $user->unsetRelation('profile');
        $user->profile()->update(['timezone' => 'UTC']);
        $user->unsetRelation('profile');
        $this->confirm($files, $token)->assertUnprocessable();
        $this->actingAs(User::factory()->create());
        $this->confirm($files, $token)->assertUnprocessable();
        $this->actingAs($user);
        $newToken = $this->preview($files)->assertOk()->json('data.preview_token');
        $this->travel(31)->minutes();
        $this->confirm($files, $newToken)->assertUnprocessable();
        $this->assertDatabaseCount('body_measurements', 0);
    }

    public function test_all_rows_are_validated_before_import_and_repeated_rows_are_deduplicated(): void
    {
        $this->actingAs(User::factory()->create());
        foreach (['2026-02-30,75', '2099-01-01,75', '2026-01-01,-1', '2026-01-01,=1+1', '2026-01-01,NaN', '2026-01-01,0', '2026-01-01,1001'] as $row) {
            $this->preview($this->files($row))->assertUnprocessable();
        }
        $this->preview($this->files("2026-03-29,75.2\n2026-03-29,75.2"))->assertOk()->assertJsonPath('data.counts.repeated_rows', 1);
        $this->preview($this->files("2026-03-29,75.2\n2026-03-29,76"))->assertUnprocessable();
        $this->assertDatabaseCount('body_measurements', 0);
    }

    public function test_unsupported_empty_oversized_non_utf8_and_exercise_only_files_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        foreach (["", "Column,Value\nA,B\n", "Fecha,Peso\n2026-01-01,\0\n", "Fecha,Peso\n2026-01-01,\xFF\n", "Fecha,Ejercicio\n2026-01-01,Cardio\n", "Fecha,Peso,Peso\n2026-01-01,70,75\n"] as $content) {
            $this->preview([UploadedFile::fake()->createWithContent('invalid.csv', $content)])->assertUnprocessable();
        }
        $this->preview([UploadedFile::fake()->create('large.csv', 2049)])->assertUnprocessable();
        $this->preview([UploadedFile::fake()->createWithContent('wrong.txt', "Fecha,Peso\n2026-01-01,75\n")])->assertUnprocessable();
        $this->preview($this->files(), 'stone')->assertUnprocessable();
    }

    public function test_imports_are_private_summaries_can_be_deleted_only_by_owner_and_manual_totals_are_added(): void
    {
        $user = User::factory()->create();
        $summary = NutritionMealSummary::factory()->for($user)->create();
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/v1/nutrition/daily?date=2026-01-01')->assertOk()->assertJsonCount(0, 'data.imported_meals');
        $this->deleteJson('/api/v1/nutrition/imported-meals/'.$summary->id)->assertForbidden();
        $this->actingAs($user);
        $food = Food::factory()->for($user)->create(['energy_kcal' => 100, 'fiber_g' => 2]);
        $this->postJson('/api/v1/nutrition/intakes', [
            'client_request_id' => (string) Str::uuid(), 'source_type' => 'food', 'food_id' => $food->id,
            'consumed_at' => '2026-01-01T12:00:00+01:00', 'meal_type' => 'lunch', 'grams' => 100,
        ])->assertCreated();
        $this->getJson('/api/v1/nutrition/daily?date=2026-01-01')->assertOk()
            ->assertJsonPath('data.nutrition_totals.energy_kcal', 350)->assertJsonPath('data.nutrition_totals.fiber_g', null);
        $this->deleteJson('/api/v1/nutrition/imported-meals/'.$summary->id)->assertNoContent();
        $this->assertDatabaseCount('nutrition_meal_summaries', 0);
    }

    public function test_guests_cannot_preview_confirm_or_delete_imports(): void
    {
        $this->postJson('/api/v1/imports/myfitnesspal/preview')->assertUnauthorized();
        $this->postJson('/api/v1/imports/myfitnesspal/confirm')->assertUnauthorized();
        $this->deleteJson('/api/v1/nutrition/imported-meals/1')->assertUnauthorized();
    }

    public function test_weight_unit_comes_from_profile_without_requiring_or_trusting_client_unit(): void
    {
        $user = User::factory()->create();
        $user->profile()->create(['unit_system' => 'metric']);
        $this->actingAs($user);
        $files = $this->files();
        $this->post('/api/v1/imports/myfitnesspal/preview', ['files' => $files], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.weight_unit', 'kg')->assertJsonPath('data.rows.0.weight_kg', 75.2);
        $this->preview($files, 'lb')->assertOk()->assertJsonPath('data.rows.0.weight_kg', 75.2);
    }
}
