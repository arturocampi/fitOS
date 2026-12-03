<?php

namespace Tests\Feature;

use App\Models\BodyMeasurement;
use App\Models\CardioSession;
use App\Models\DailyStepLog;
use App\Models\Food;
use App\Models\FoodIntake;
use App\Models\FoodIntakeItem;
use App\Models\NutritionMealSummary;
use App\Models\SleepLog;
use App\Models\User;
use App\Models\WorkoutExercise;
use App\Models\WorkoutSession;
use App\Models\WorkoutSet;
use App\Services\PersonalReportService;
use App\Services\ReportPresentation;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class PersonalReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-11T12:00:00Z'));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function account(array $profile = []): User
    {
        $user = User::factory()->create();
        $user->profile()->create([...['height_cm' => 180, 'timezone' => 'Europe/Madrid'], ...$profile]);
        return $user;
    }

    private function reportQuery(array $input = []): string
    {
        return '?'.http_build_query($input ?: ['period' => 'custom', 'from' => '2026-01-15', 'to' => '2026-01-18']);
    }

    public function test_calendar_bounds_handle_year_leap_month_and_current_periods(): void
    {
        $user = $this->account();
        $service = app(PersonalReportService::class);
        $week = $service->bounds($user, ['period' => 'week', 'reference_date' => '2026-01-01']);
        $this->assertSame(['2025-12-29', '2026-01-04', 7], [$week['from'], $week['to'], $week['days']]);
        $month = $service->bounds($user, ['period' => 'month', 'reference_date' => '2024-02-20']);
        $this->assertSame(['2024-02-01', '2024-02-29', 29], [$month['from'], $month['to'], $month['days']]);
        $current = $service->bounds($user, ['period' => 'week', 'reference_date' => '2026-11-11']);
        $this->assertSame(['2026-11-09', '2026-11-11', 3, true], [$current['from'], $current['to'], $current['days'], $current['in_progress']]);
        $this->assertSame('2026-11-15', $current['calendar_end']);
    }

    public function test_invalid_dates_ownership_parameters_and_long_intervals_are_rejected(): void
    {
        $this->actingAs($this->account());
        foreach ([
            ['period' => 'invalid'], ['period' => 'week', 'reference_date' => '2026-11-12'],
            ['period' => 'custom', 'from' => '2026-01-18', 'to' => '2026-01-15'],
            ['period' => 'custom', 'from' => '1899-12-31', 'to' => '1900-01-01'],
            ['period' => 'custom', 'from' => '2026-01-01', 'to' => '2026-04-03'],
            ['period' => 'month', 'reference_date' => '2026-02-30'],
            ['period' => 'week', 'reference_date' => '2026-01-15', 'from' => '2026-01-01'],
            ['period' => 'custom', 'from' => '2026-01-15', 'to' => '2026-01-18', 'user_id' => 99],
        ] as $input) {
            $this->getJson('/api/v1/reports/summary'.$this->reportQuery($input))->assertUnprocessable();
        }
        $this->getJson('/api/v1/reports/summary'.$this->reportQuery(['period' => 'custom', 'from' => '2026-01-01', 'to' => '2026-04-02']))
            ->assertOk()->assertJsonPath('data.period.days', 92);
    }

    public function test_empty_report_keeps_unknowns_and_explicit_coverage(): void
    {
        $response = $this->actingAs($this->account())->getJson('/api/v1/reports/summary'.$this->reportQuery())
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertJsonPath('data.coverage.recorded_days', 0)->assertJsonPath('data.coverage.total_days', 4)
            ->assertJsonPath('data.training.total_volume_kg', null)->assertJsonPath('data.nutrition.nutrients.energy_kcal.average', null)
            ->assertJsonPath('data.activity.steps.total_steps', null)->assertJsonPath('data.days.0.weight_kg', null)
            ->assertJsonPath('data.days.0.steps', null)->assertJsonPath('data.body.metrics.0.difference', null);
        $pdf = $this->get('/api/v1/reports/pdf'.$this->reportQuery().'&expected_digest='.$response->json('data.digest'))->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
    }

    public function test_body_uses_valid_samples_per_metric_and_local_calendar_dates(): void
    {
        $user = $this->account();
        BodyMeasurement::factory()->create(['user_id' => $user->id, 'measured_on' => '2026-01-15', 'measured_at' => '2026-01-14T12:00:00Z', 'weight_kg' => 80, 'body_fat_percent' => 20]);
        BodyMeasurement::factory()->create(['user_id' => $user->id, 'measured_at' => '2026-01-16T10:00:00Z', 'weight_kg' => 78, 'body_fat_percent' => 18]);
        BodyMeasurement::factory()->create(['user_id' => $user->id, 'measured_at' => '2026-01-17T10:00:00Z', 'weight_kg' => null, 'body_fat_percent' => 17]);
        BodyMeasurement::factory()->create(['user_id' => $user->id, 'measured_at' => '2026-01-14T22:59:59Z', 'weight_kg' => 100]);
        $data = $this->actingAs($user)->getJson('/api/v1/reports/summary'.$this->reportQuery())->assertOk()->json('data');
        $metrics = collect($data['body']['metrics'])->keyBy('key');
        $this->assertSame(3, $data['body']['records']);
        $this->assertSame(2, $metrics['weight_kg']['samples']);
        $this->assertEquals(-2, $metrics['weight_kg']['difference']);
        $this->assertSame('2026-01-15', $metrics['weight_kg']['first']['date']);
        $this->assertEquals(-3, $metrics['body_fat_percent']['difference']);
        $this->assertSame('pp', $metrics['body_fat_percent']['difference_unit']);
        $this->assertSame('estimated', $metrics['fat_mass_kg']['first']['kind']);
        $this->assertEquals(24.07, $metrics['bmi']['last']['value']);
        $this->assertNull($data['days'][2]['weight_kg']);
    }

    public function test_nutrition_uses_snapshots_imports_zeroes_and_complete_day_denominators(): void
    {
        $user = $this->account();
        $food = Food::factory()->create(['user_id' => $user->id]);
        foreach ([['2026-01-15T10:00:00Z', 200], ['2026-01-16T10:00:00Z', null]] as [$date, $energy]) {
            $intake = FoodIntake::factory()->create(['user_id' => $user->id, 'consumed_at' => $date]);
            FoodIntakeItem::factory()->create(['food_intake_id' => $intake->id, 'food_id' => $food->id, 'energy_kcal_per_100g' => $energy]);
        }
        NutritionMealSummary::factory()->create(['user_id' => $user->id, 'consumed_on' => '2026-01-15', 'energy_kcal' => 300, 'protein_g' => 20]);
        NutritionMealSummary::factory()->create(['user_id' => $user->id, 'consumed_on' => '2026-01-17', 'energy_kcal' => 0, 'protein_g' => 0, 'carbohydrates_g' => 0, 'fat_g' => 0, 'fiber_g' => 0]);
        $food->update(['energy_kcal' => 999, 'protein_g' => 99]);
        $this->actingAs($user)->getJson('/api/v1/reports/summary'.$this->reportQuery())->assertOk()
            ->assertJsonPath('data.nutrition.recorded_days', 3)->assertJsonPath('data.nutrition.missing_days', 1)
            ->assertJsonPath('data.nutrition.nutrients.energy_kcal.known_days', 2)
            ->assertJsonPath('data.nutrition.nutrients.energy_kcal.total', null)->assertJsonPath('data.nutrition.nutrients.energy_kcal.average', 250)
            ->assertJsonPath('data.nutrition.nutrients.protein_g.total', 40)->assertJsonPath('data.nutrition.nutrients.protein_g.average', 13.333)
            ->assertJsonPath('data.days.0.nutrition.energy_kcal', 500)->assertJsonPath('data.days.2.nutrition.energy_kcal', 0)
            ->assertJsonPath('data.days.3.nutrition.energy_kcal', null);
    }

    public function test_training_excludes_unfinished_sessions_and_unperformed_or_warmup_sets(): void
    {
        $user = $this->account();
        foreach (['completed', 'cancelled', 'in_progress'] as $status) {
            $session = WorkoutSession::factory()->create(['user_id' => $user->id, 'status' => $status, 'started_at' => '2026-01-15T12:00:00Z']);
            $exercise = WorkoutExercise::factory()->create(['workout_session_id' => $session->id]);
            foreach ([[50, true, 'working'], [null, true, 'working'], [0, true, 'working'], [100, false, 'working'], [200, true, 'warmup']] as $index => [$load, $complete, $type]) {
                WorkoutSet::factory()->create(['workout_exercise_id' => $exercise->id, 'position' => $index + 1, 'is_completed' => $complete, 'set_type' => $type, 'load_kg' => $load, 'repetitions' => 10]);
            }
        }
        $this->actingAs($user)->getJson('/api/v1/reports/summary'.$this->reportQuery())->assertOk()
            ->assertJsonPath('data.training.completed_sessions', 1)->assertJsonPath('data.training.completed_working_sets', 3)
            ->assertJsonPath('data.training.total_volume_kg', 500)->assertJsonPath('data.training.known_volume_sets', 2)
            ->assertJsonPath('data.training.unknown_volume_sets', 1)->assertJsonPath('data.training.volume_complete', false);
    }

    public function test_activity_respects_dst_day_boundaries_unknown_distances_and_zero_steps(): void
    {
        $user = $this->account();
        DailyStepLog::factory()->create(['user_id' => $user->id, 'logged_on' => '2026-03-29', 'steps' => 0]);
        CardioSession::factory()->create(['user_id' => $user->id, 'started_at' => '2026-03-28T23:30:00Z', 'duration_seconds' => 1800, 'distance_km' => 5]);
        CardioSession::factory()->create(['user_id' => $user->id, 'started_at' => '2026-03-29T20:00:00Z', 'duration_seconds' => 1800, 'distance_km' => null]);
        CardioSession::factory()->create(['user_id' => $user->id, 'started_at' => '2026-03-29T22:00:00Z', 'duration_seconds' => 1800, 'distance_km' => 100]);
        SleepLog::factory()->create(['user_id' => $user->id, 'started_at' => '2026-03-28T23:00:00Z', 'ended_at' => '2026-03-29T06:00:00Z']);
        $this->actingAs($user)->getJson('/api/v1/reports/summary'.$this->reportQuery(['period' => 'custom', 'from' => '2026-03-29', 'to' => '2026-03-29']))->assertOk()
            ->assertJsonPath('data.activity.steps.total_steps', 0)->assertJsonPath('data.activity.steps.average_steps', 0)
            ->assertJsonPath('data.activity.cardio.sessions', 2)->assertJsonPath('data.activity.cardio.total_distance_km', null)
            ->assertJsonPath('data.activity.cardio.known_distance_sessions', 1)->assertJsonPath('data.days.0.cardio_minutes', 60)
            ->assertJsonPath('data.days.0.sleep_hours', 7)->assertJsonPath('data.days.0.has_data', true);
    }

    public function test_reports_are_private_even_for_admins_and_disabled_accounts(): void
    {
        $this->getJson('/api/v1/reports/summary'.$this->reportQuery())->assertUnauthorized();
        $owner = $this->account();
        BodyMeasurement::factory()->create(['user_id' => $owner->id, 'measured_at' => '2026-01-15T12:00:00Z']);
        $other = $this->account();
        $other->forceFill(['role' => 'admin'])->save();
        $this->actingAs($other)->getJson('/api/v1/reports/summary'.$this->reportQuery())->assertOk()->assertJsonPath('data.body.records', 0);
        $this->getJson('/api/v1/reports/summary'.$this->reportQuery(['period' => 'custom', 'from' => '2026-01-15', 'to' => '2026-01-18', 'owner_id' => $owner->id]))->assertUnprocessable();
        $other->forceFill(['is_active' => false])->save();
        $this->getJson('/api/v1/reports/summary'.$this->reportQuery())->assertUnauthorized();
    }

    public function test_download_requires_matching_preview_and_rejects_data_or_preference_changes(): void
    {
        $user = $this->account();
        $row = BodyMeasurement::factory()->create(['user_id' => $user->id, 'measured_at' => '2026-01-15T12:00:00Z']);
        $this->actingAs($user);
        $digest = $this->getJson('/api/v1/reports/summary'.$this->reportQuery())->assertOk()->json('data.digest');
        $this->getJson('/api/v1/reports/pdf'.$this->reportQuery())->assertUnprocessable();
        $row->update(['weight_kg' => 79]);
        $this->getJson('/api/v1/reports/pdf'.$this->reportQuery().'&expected_digest='.$digest)->assertConflict();
        $digest = $this->getJson('/api/v1/reports/summary'.$this->reportQuery())->assertOk()->json('data.digest');
        $user->profile->update(['unit_system' => 'imperial']);
        $this->getJson('/api/v1/reports/pdf'.$this->reportQuery().'&expected_digest='.$digest)->assertConflict();
    }

    public function test_real_pdf_is_readable_unicode_escaped_private_and_uses_preferences(): void
    {
        Storage::fake('private');
        $user = $this->account(['unit_system' => 'imperial', 'date_format' => 'MM/DD/YYYY']);
        $user->update(['name' => "Álvaro <img src='http://127.0.0.1:9/probe'>"]);
        BodyMeasurement::factory()->create(['user_id' => $user->id, 'measured_at' => '2026-01-15T12:00:00Z']);
        $query = $this->reportQuery(['period' => 'month', 'reference_date' => '2026-01-15']);
        $data = $this->actingAs($user)->getJson('/api/v1/reports/summary'.$query)->assertOk()->json('data');
        $response = $this->get('/api/v1/reports/pdf'.$query.'&expected_digest='.$data['digest']);
        $response->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringContainsString('fitos-informe-2026-01-01_2026-01-31.pdf', $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $process = new Process(['pdftotext', '-', '-']);
        $process->setInput($response->getContent());
        $process->mustRun();
        $text = $process->getOutput();
        $this->assertStringContainsString('Informe mensual', $text);
        $this->assertStringContainsString('Músculo esquelético', $text);
        $this->assertStringContainsString('176,37 lb', $text);
        $this->assertStringContainsString('01/31/2026', $text);
        $this->assertStringContainsString('<img', $text);
        $this->assertStringContainsString('Metodología y límites', $text);
        $this->assertCount(0, Storage::disk('private')->allFiles());
        $present = new ReportPresentation($data);
        $this->assertSame('0 g', $present->number(0, 'g'));
        $this->assertSame('0,001 g', $present->number(0.001, 'g'));
    }

    public function test_query_count_does_not_grow_with_the_number_of_days(): void
    {
        $user = $this->account()->load('profile');
        for ($day = 1; $day <= 31; $day++) {
            $intake = FoodIntake::factory()->create(['user_id' => $user->id, 'consumed_at' => sprintf('2026-01-%02dT12:00:00Z', $day)]);
            FoodIntakeItem::factory()->create(['food_intake_id' => $intake->id]);
        }
        $count = 0;
        DB::listen(function () use (&$count) {
            $count++;
        });
        $service = app(PersonalReportService::class);
        $service->build($user, ['period' => 'week', 'reference_date' => '2026-01-15']);
        $weekQueries = $count;
        $service->build($user, ['period' => 'month', 'reference_date' => '2026-01-15']);
        $this->assertLessThanOrEqual($weekQueries + 2, $count - $weekQueries);
    }

    public function test_large_record_sets_are_rejected_before_loading_them(): void
    {
        $user = $this->account();
        $rows = array_fill(0, PersonalReportService::MAX_RECORDS + 1, ['user_id' => $user->id, 'measured_at' => '2026-01-15 12:00:00', 'weight_kg' => 80, 'source_type' => 'manual']);
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('body_measurements')->insert($chunk);
        }
        $this->actingAs($user)->getJson('/api/v1/reports/summary'.$this->reportQuery())->assertUnprocessable()->assertJsonValidationErrors('period');
    }

    public function test_generation_has_a_real_per_user_rate_limit(): void
    {
        $this->actingAs($this->account());
        for ($index = 0; $index < 10; $index++) {
            $this->getJson('/api/v1/reports/summary'.$this->reportQuery())->assertOk();
        }
        $this->getJson('/api/v1/reports/summary'.$this->reportQuery())->assertTooManyRequests();
    }
}
