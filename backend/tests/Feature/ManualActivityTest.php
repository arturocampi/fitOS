<?php

namespace Tests\Feature;

use App\Models\CardioSession;
use App\Models\DailyStepLog;
use App\Models\SleepLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ManualActivityTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $user = User::factory()->create();
        $user->profile()->create(['timezone' => 'Europe/Madrid']);
        return $user;
    }

    private function payload(string $kind, array $extra = []): array
    {
        return array_replace(match ($kind) {
            'steps' => ['logged_on' => '2026-03-29', 'steps' => 0],
            'cardio' => ['client_request_id' => (string) Str::uuid(), 'activity_type' => 'walking', 'started_at' => '2026-03-29T10:00:00+02:00', 'duration_seconds' => 1800],
            'sleep' => ['client_request_id' => (string) Str::uuid(), 'started_at' => '2026-03-28T23:00:00+01:00', 'ended_at' => '2026-03-29T07:00:00+02:00'],
        }, $extra);
    }

    public function test_steps_crud_unique_day_zero_and_timezone_stability(): void
    {
        $user = $this->owner();
        $this->actingAs($user);
        $id = $this->postJson('/api/v1/activity/steps', $this->payload('steps'))->assertCreated()
            ->assertJsonPath('data.steps', 0)->assertJsonPath('data.source_type', 'manual')->json('data.id');
        $this->postJson('/api/v1/activity/steps', $this->payload('steps', ['steps' => 10]))->assertUnprocessable();
        $this->patchJson('/api/v1/activity/steps/'.$id, ['steps' => 8000])->assertOk()->assertJsonPath('data.steps', 8000);
        $other = $this->postJson('/api/v1/activity/steps', $this->payload('steps', ['logged_on' => '2026-03-28']))->assertCreated()->json('data.id');
        $this->patchJson('/api/v1/activity/steps/'.$other, ['logged_on' => '2026-03-29'])->assertUnprocessable();
        $this->getJson('/api/v1/activity/steps?from=2026-03-29&to=2026-03-29')->assertOk()->assertJsonCount(1, 'data');
        $user->profile()->update(['timezone' => 'Pacific/Honolulu']);
        $user->unsetRelation('profile');
        $this->getJson('/api/v1/activity/steps/'.$id)->assertOk()->assertJsonPath('data.logged_on', '2026-03-29');
        $this->deleteJson('/api/v1/activity/steps/'.$id)->assertNoContent();
        $this->getJson('/api/v1/activity/steps/'.$id)->assertNotFound();
    }

    public function test_cardio_crud_idempotency_canonical_utc_and_partial_validation(): void
    {
        $this->actingAs($this->owner());
        $payload = $this->payload('cardio', ['distance_km' => 0, 'average_heart_rate' => 100, 'maximum_heart_rate' => 140]);
        $id = $this->postJson('/api/v1/activity/cardio', $payload)->assertCreated()
            ->assertJsonPath('data.started_at', '2026-03-29T08:00:00.000000Z')->assertJsonPath('data.distance_km', 0)->json('data.id');
        $this->postJson('/api/v1/activity/cardio', [...$payload, 'notes' => 'Reintento'])->assertCreated()->assertJsonPath('data.id', $id)->assertJsonPath('data.notes', null);
        $this->assertDatabaseCount('cardio_sessions', 1);
        $this->patchJson('/api/v1/activity/cardio/'.$id, ['maximum_heart_rate' => 90])->assertUnprocessable();
        $this->patchJson('/api/v1/activity/cardio/'.$id, ['maximum_heart_rate' => null, 'distance_km' => null, 'notes' => 'Paseo'])
            ->assertOk()->assertJsonPath('data.distance_km', null)->assertJsonPath('data.average_heart_rate', 100);
        $this->getJson('/api/v1/activity/cardio/'.$id)->assertOk()->assertJsonPath('data.notes', 'Paseo');
        $this->deleteJson('/api/v1/activity/cardio/'.$id)->assertNoContent();
    }

    public function test_sleep_crosses_midnight_dst_and_is_filtered_by_waking_day(): void
    {
        $this->actingAs($this->owner());
        $payload = $this->payload('sleep');
        $id = $this->postJson('/api/v1/activity/sleep', $payload)->assertCreated()->assertJsonPath('data.duration_seconds', 7 * 3600)->assertJsonPath('data.quality', null)->json('data.id');
        $this->postJson('/api/v1/activity/sleep', $payload)->assertCreated()->assertJsonPath('data.id', $id);
        $this->assertDatabaseCount('sleep_logs', 1);
        $this->getJson('/api/v1/activity/sleep?from=2026-03-28&to=2026-03-28')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/activity/sleep?from=2026-03-29&to=2026-03-29')->assertOk()->assertJsonCount(1, 'data');
        $this->patchJson('/api/v1/activity/sleep/'.$id, ['started_at' => '2026-03-29T08:00:00+02:00'])->assertUnprocessable();
        $this->patchJson('/api/v1/activity/sleep/'.$id, ['quality' => 4, 'ended_at' => '2026-03-29T08:00:00+02:00'])->assertOk()->assertJsonPath('data.duration_seconds', 8 * 3600);
        $this->postJson('/api/v1/activity/sleep', $this->payload('sleep', ['started_at' => '2026-10-24T23:00:00+02:00', 'ended_at' => '2026-10-25T07:00:00+01:00']))
            ->assertCreated()->assertJsonPath('data.duration_seconds', 9 * 3600);
        $this->deleteJson('/api/v1/activity/sleep/'.$id)->assertNoContent();
    }

    public static function invalidActivity(): array
    {
        return [
            ['steps', ['steps' => -1]], ['steps', ['steps' => 1.5]], ['steps', ['steps' => 200001]], ['steps', ['logged_on' => '2026-02-30']], ['steps', ['logged_on' => '2099-01-01']],
            ['cardio', ['activity_type' => 'unknown']], ['cardio', ['started_at' => '2026-03-29T10:00:00']], ['cardio', ['duration_seconds' => 0]], ['cardio', ['duration_seconds' => 86401]], ['cardio', ['distance_km' => -1]], ['cardio', ['average_heart_rate' => 251]], ['cardio', ['average_heart_rate' => 150, 'maximum_heart_rate' => 100]], ['cardio', ['client_request_id' => 'bad']],
            ['sleep', ['quality' => 6]], ['sleep', ['ended_at' => '2026-03-28T20:00:00Z']], ['sleep', ['ended_at' => '2026-03-30T08:00:00Z']], ['sleep', ['ended_at' => '2099-01-01T08:00:00Z']],
            ['steps', ['source_type' => 'wearable']], ['cardio', ['source_type' => 'myfitnesspal']], ['sleep', ['source_type' => 'automatic']],
        ];
    }

    #[DataProvider('invalidActivity')]
    public function test_validation_rejects_invalid_manual_activity(string $kind, array $invalid): void
    {
        $this->actingAs($this->owner())->postJson('/api/v1/activity/'.$kind, $this->payload($kind, $invalid))->assertUnprocessable();
    }

    public function test_future_cardio_end_and_partial_sleep_range_are_rejected(): void
    {
        $this->actingAs($this->owner());
        $this->postJson('/api/v1/activity/cardio', $this->payload('cardio', ['started_at' => now()->subMinutes(5)->toISOString(), 'duration_seconds' => 3600]))->assertUnprocessable();
        $id = $this->postJson('/api/v1/activity/sleep', $this->payload('sleep'))->assertCreated()->json('data.id');
        $this->patchJson('/api/v1/activity/sleep/'.$id, ['ended_at' => '2026-03-28T20:00:00Z'])->assertUnprocessable();
        $this->getJson('/api/v1/activity/sleep/'.$id)->assertOk()->assertJsonPath('data.duration_seconds', 7 * 3600);
    }

    public function test_resources_and_summary_are_isolated_and_authentication_is_required(): void
    {
        foreach (['steps', 'cardio', 'sleep', 'summary?from=2026-03-29&to=2026-03-29'] as $path) {
            $this->getJson('/api/v1/activity/'.$path)->assertUnauthorized();
        }
        $owner = $this->owner();
        $other = $this->owner();
        $this->actingAs($owner);
        $ids = [];
        foreach (['steps', 'cardio', 'sleep'] as $kind) {
            $ids[$kind] = $this->postJson('/api/v1/activity/'.$kind, $this->payload($kind))->assertCreated()->json('data.id');
        }
        $this->actingAs($other);
        foreach ($ids as $kind => $id) {
            $this->getJson('/api/v1/activity/'.$kind)->assertOk()->assertJsonCount(0, 'data');
            $this->getJson('/api/v1/activity/'.$kind.'/'.$id)->assertForbidden();
            $this->patchJson('/api/v1/activity/'.$kind.'/'.$id, [])->assertForbidden();
            $this->deleteJson('/api/v1/activity/'.$kind.'/'.$id)->assertForbidden();
        }
        $this->getJson('/api/v1/activity/summary?from=2026-03-29&to=2026-03-29')->assertOk()
            ->assertJsonPath('data.steps.total_steps', null)->assertJsonPath('data.cardio.sessions', 0)->assertJsonPath('data.sleep.logs', 0);
        $this->postJson('/api/v1/activity/steps', [...$this->payload('steps'), 'user_id' => $owner->id])->assertCreated();
        $this->assertDatabaseHas('daily_step_logs', ['user_id' => $other->id]);
        $owner->delete();
        $this->assertDatabaseCount('daily_step_logs', 1);
        $this->assertDatabaseCount('cardio_sessions', 0);
        $this->assertDatabaseCount('sleep_logs', 0);
    }

    public function test_summary_retains_missing_days_and_zero_and_calculates_only_recorded_days(): void
    {
        $user = $this->owner();
        $this->actingAs($user);
        DailyStepLog::factory()->for($user)->create(['logged_on' => '2026-03-29', 'steps' => 0]);
        DailyStepLog::factory()->for($user)->create(['logged_on' => '2026-03-30', 'steps' => 10000]);
        CardioSession::factory()->for($user)->create(['started_at' => '2026-03-29T08:00:00Z', 'duration_seconds' => 1800, 'distance_km' => 0]);
        CardioSession::factory()->for($user)->create(['started_at' => '2026-03-29T09:00:00Z', 'duration_seconds' => 1200, 'distance_km' => null]);
        SleepLog::factory()->for($user)->create(['started_at' => '2026-03-28T22:00:00Z', 'ended_at' => '2026-03-29T05:00:00Z']);
        SleepLog::factory()->for($user)->create(['started_at' => '2026-03-29T12:00:00Z', 'ended_at' => '2026-03-29T13:00:00Z']);
        $this->getJson('/api/v1/activity/summary?from=2026-03-28&to=2026-03-30')->assertOk()
            ->assertJsonCount(3, 'data.series')->assertJsonPath('data.steps.total_steps', 10000)->assertJsonPath('data.steps.average_steps', 5000)
            ->assertJsonPath('data.steps.recorded_days', 2)->assertJsonPath('data.cardio.total_duration_seconds', 3000)
            ->assertJsonPath('data.cardio.total_distance_km', null)->assertJsonPath('data.cardio.known_distance_sessions', 1)
            ->assertJsonPath('data.sleep.total_duration_seconds', 28800)->assertJsonPath('data.sleep.average_hours_per_recorded_day', 8)
            ->assertJsonPath('data.series.0.steps', null)->assertJsonPath('data.series.1.steps', 0)
            ->assertJsonPath('data.series.2.sleep_duration_seconds', null);
    }

    public function test_filters_use_profile_timezone_and_pagination_is_stable(): void
    {
        $user = $this->owner();
        CardioSession::factory()->count(22)->for($user)->create(['started_at' => '2026-03-28T23:30:00Z']);
        $this->actingAs($user)->getJson('/api/v1/activity/cardio?from=2026-03-29&to=2026-03-29&per_page=20')->assertOk()
            ->assertJsonCount(20, 'data')->assertJsonPath('meta.total', 22)->assertJsonPath('meta.last_page', 2);
        $this->getJson('/api/v1/activity/cardio?from=2026-03-28&to=2026-03-28')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/activity/summary?from=2026-03-29&to=2026-03-29')->assertOk()->assertJsonPath('data.cardio.sessions', 22);
        $user->profile()->update(['timezone' => 'Pacific/Honolulu']);
        $user->unsetRelation('profile');
        $this->getJson('/api/v1/activity/cardio?from=2026-03-28&to=2026-03-28')->assertOk()->assertJsonPath('meta.total', 22);
        $this->getJson('/api/v1/activity/summary?from=2026-03-29&to=2026-03-29')->assertOk()->assertJsonPath('data.cardio.sessions', 0);
        foreach (['from=2026-03-29&to=2026-03-28', 'per_page=101'] as $invalid) {
            $this->getJson('/api/v1/activity/steps?'.$invalid)->assertUnprocessable();
        }
        $this->getJson('/api/v1/activity/summary?from=2025-01-01&to=2026-01-02')->assertUnprocessable();
        $this->getJson('/api/v1/activity/summary')->assertUnprocessable();
    }
}
