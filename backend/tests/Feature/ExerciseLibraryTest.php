<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExerciseLibraryTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return [...[
            'name' => 'Press inclinado',
            'primary_muscle_group' => 'chest',
            'equipment' => 'dumbbells',
            'instructions' => 'Controlar el descenso.',
        ], ...$overrides];
    }

    public function test_exercise_crud_filters_archive_and_pagination(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $id = $this->postJson('/api/v1/training/exercises', $this->payload())
            ->assertCreated()
            ->assertJsonMissingPath('data.user_id')
            ->assertJsonMissingPath('data.station_zone')
            ->json('data.id');

        $other = $this->postJson('/api/v1/training/exercises', $this->payload([
            'name' => 'Remo en polea',
            'primary_muscle_group' => 'back',
            'equipment' => 'cable',
        ]))->assertCreated()->json('data.id');

        $this->getJson('/api/v1/training/exercises?per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/training/exercises?q=REMO&muscle_group=back&equipment=cable')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $other);

        $this->getJson('/api/v1/training/exercises/'.$id)->assertOk();
        $this->patchJson('/api/v1/training/exercises/'.$id, ['name' => 'Press inclinado revisado'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Press inclinado revisado');
        $this->patchJson('/api/v1/training/exercises/'.$id, ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
        $this->getJson('/api/v1/training/exercises')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/training/exercises?status=archived')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $id);
        $this->getJson('/api/v1/training/exercises?status=all')->assertJsonCount(2, 'data');

        $this->deleteJson('/api/v1/training/exercises/'.$id)->assertNoContent();
        $this->assertDatabaseMissing('exercises', ['id' => $id]);
    }

    public function test_exercise_validation_and_duplicate_names(): void
    {
        $this->actingAs(User::factory()->create());

        $this->postJson('/api/v1/training/exercises', $this->payload())->assertCreated();
        $this->postJson('/api/v1/training/exercises', $this->payload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
        $this->postJson('/api/v1/training/exercises', $this->payload([
            'name' => '',
            'primary_muscle_group' => 'unknown',
            'equipment' => 'teleport',
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'name',
            'primary_muscle_group',
            'equipment',
        ]);
        $this->getJson('/api/v1/training/exercises?status=invalid&per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status', 'per_page']);
    }

    public function test_exercises_are_isolated_between_users(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $exercise = Exercise::factory()->for($owner)->create();

        $this->actingAs($other);
        $this->getJson('/api/v1/training/exercises')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/training/exercises/'.$exercise->id)->assertForbidden();
        $this->patchJson('/api/v1/training/exercises/'.$exercise->id, ['name' => 'Ajeno'])->assertForbidden();
        $this->deleteJson('/api/v1/training/exercises/'.$exercise->id)->assertForbidden();
        $this->postJson('/api/v1/training/exercises', [
            ...$this->payload(['name' => 'Ejercicio propio']),
            'user_id' => $owner->id,
        ])->assertCreated();

        $this->assertSame(1, $other->exercises()->count());
        $this->assertSame(1, $owner->exercises()->count());
    }

    public function test_anonymous_user_cannot_access_exercises(): void
    {
        $this->getJson('/api/v1/training/exercises')->assertUnauthorized();
        $this->postJson('/api/v1/training/exercises', $this->payload())->assertUnauthorized();
    }
}
