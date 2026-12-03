<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DateOnlyMeasurementTest extends TestCase
{
    use RefreshDatabase;

    public function test_date_only_measurements_can_be_created_edited_and_filtered_across_timezones(): void
    {
        $user = User::factory()->create();
        $user->profile()->create(['timezone' => 'Europe/Madrid']);
        $this->actingAs($user);
        $id = $this->postJson('/api/v1/measurements', ['measured_on' => '2026-03-29', 'weight_kg' => 80])->assertCreated()
            ->assertJsonPath('data.measurement_date', '2026-03-29')->assertJsonPath('data.time_precision', 'date')->json('data.id');
        $user->profile()->update(['timezone' => 'Pacific/Honolulu']);
        $user->unsetRelation('profile');
        $this->getJson('/api/v1/measurements?from=2026-03-29&to=2026-03-29')->assertOk()->assertJsonCount(1, 'data');
        $this->patchJson('/api/v1/measurements/'.$id, ['measured_on' => '2026-03-30', 'weight_kg' => 79])->assertOk()
            ->assertJsonPath('data.measurement_date', '2026-03-30')->assertJsonPath('data.time_precision', 'date');
        $this->getJson('/api/v1/measurements?from=2026-03-29&to=2026-03-29')->assertOk()->assertJsonCount(0, 'data');
        $this->postJson('/api/v1/measurements', ['measured_on' => '2026-02-30', 'weight_kg' => 80])->assertUnprocessable();
        $this->postJson('/api/v1/measurements', ['measured_on' => '2099-01-01', 'weight_kg' => 80])->assertUnprocessable();
        $this->postJson('/api/v1/measurements', ['measured_on' => '2026-03-30', 'measured_at' => '2026-03-30T12:00:00Z', 'weight_kg' => 80])->assertUnprocessable();
        $this->actingAs(User::factory()->create());
        $this->patchJson('/api/v1/measurements/'.$id, ['measured_on' => '2026-03-31'])->assertForbidden();
    }
}
