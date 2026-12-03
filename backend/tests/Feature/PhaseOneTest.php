<?php

namespace Tests\Feature;

use App\Models\BodyMeasurement;
use App\Models\Goal;
use App\Models\MeasurementDocument;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PhaseOneTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $u = User::factory()->create();
        UserProfile::factory()->for($u)->create();

        return $u;
    }

    private function measurement(array $extra = []): array
    {
        return [...['measured_at' => '2026-01-01T10:00:00+01:00', 'weight_kg' => 80, 'body_fat_percent' => 20, 'source_type' => 'manual'], ...$extra];
    }

    private function maliciousFile(): UploadedFile
    {
        $p = tempnam(sys_get_temp_dir(), 'fitos-test-');
        file_put_contents($p, '<script>alert(1)</script>');
        return new UploadedFile($p, 'fake.pdf', 'application/pdf', null, true);
    }
    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('inbody.pdf', "%PDF-1.4\n1 0 obj <</Type /Catalog>> endobj\n%%EOF");
    }

    public function test_register_profile_logout_and_login(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->postJson('/api/v1/register', ['name' => 'Prueba', 'email' => 'TEST@example.test', 'password' => 'Password12345', 'password_confirmation' => 'Password12345'])->assertCreated()->assertJsonPath('data.profile.timezone', 'Europe/Madrid')->assertJsonMissingPath('data.password');
        $this->getJson('/api/v1/me')->assertOk();
        $this->patchJson('/api/v1/me/profile', ['height_cm' => 180, 'timezone' => 'Atlantic/Canary', 'unit_system' => 'metric'])->assertOk()->assertJsonPath('data.profile.height_cm', 180);
        $this->patchJson('/api/v1/me/profile', ['height_cm' => 0, 'timezone' => 'Invalid', 'unit_system' => 'unknown'])->assertUnprocessable()->assertJsonValidationErrors(['height_cm', 'timezone', 'unit_system']);
        $this->postJson('/api/v1/logout')->assertNoContent();
        \Illuminate\Support\Facades\Auth::forgetGuards();
        $this->postJson('/api/v1/login', ['email' => 'test@example.test', 'password' => 'wrong'])->assertUnprocessable();
        $this->postJson('/api/v1/login', ['email' => 'test@example.test', 'password' => 'Password12345', 'remember' => true])
            ->assertOk()
            ->assertCookie(Auth::guard('web')->getRecallerName());
        $this->assertNotNull(User::where('email', 'test@example.test')->value('remember_token'));
    }

    public function test_auth_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/login', ['email' => 'nobody@example.test', 'password' => 'wrong'])->assertUnprocessable();
        }
        $this->postJson('/api/v1/login', ['email' => 'nobody@example.test', 'password' => 'wrong'])->assertTooManyRequests();
        $this->postJson('/api/v1/register', [
            'name' => 'Registro separado',
            'email' => 'new@example.test',
            'password' => 'Password12345',
            'password_confirmation' => 'Password12345',
        ])->assertCreated();
    }

    public function test_measurement_crud_dashboard_compare_and_timezone_filters(): void
    {
        $u = $this->owner();
        $this->actingAs($u);
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('data.latest', null);
        $a = $this->postJson('/api/v1/measurements', $this->measurement())->assertCreated()->assertJsonPath('data.metrics.fat_mass_kg.kind', 'estimated')->json('data.id');
        $b = $this->postJson('/api/v1/measurements', $this->measurement(['measured_at' => '2026-01-02T00:30:00+01:00', 'weight_kg' => 78, 'body_fat_percent' => 18]))->assertCreated()->json('data.id');
        $this->getJson('/api/v1/measurements?from=2026-01-02&to=2026-01-02')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.measurement_date', '2026-01-02');
        $this->getJson('/api/v1/measurements/'.$a)->assertOk();
        $this->getJson('/api/v1/dashboard')->assertJsonPath('data.latest.id', $b)->assertJsonPath('data.differences.weight_kg.absolute', -2)->assertJsonCount(2, 'data.series');
        $this->getJson("/api/v1/measurements/compare?first_id=$a&second_id=$b")->assertOk()->assertJsonPath('data.differences.body_fat_percent.absolute', -2)->assertJsonPath('data.differences.body_fat_percent.unit', 'pp');
        $this->patchJson('/api/v1/measurements/'.$b, ['weight_kg' => 77, 'waist_cm' => null])->assertOk()->assertJsonPath('data.weight_kg', 77);
        $this->deleteJson('/api/v1/measurements/'.$a)->assertNoContent();
        $this->getJson('/api/v1/measurements/'.$a)->assertNotFound();
    }

    public static function invalidMeasurements(): array
    {
        return [[['weight_kg' => 0]], [['body_fat_percent' => 101]], [['waist_cm' => -1]], [['measured_at' => '2035-01-01T10:00:00Z']], [['measured_at' => '2026-01-01']], [['source_type' => 'ocr']], [['weight_kg' => null, 'body_fat_percent' => null]]];
    }

    #[DataProvider('invalidMeasurements')]
    public function test_measurement_validation(array $invalid): void
    {
        $this->actingAs($this->owner())->postJson('/api/v1/measurements', $this->measurement($invalid))->assertUnprocessable();
    }

    public function test_optional_metrics_are_not_zero_and_cannot_clear_every_metric(): void
    {
        $this->actingAs($this->owner());
        $id = $this->postJson('/api/v1/measurements', ['measured_at' => '2026-01-01T10:00:00Z', 'waist_cm' => 85])->assertCreated()->assertJsonPath('data.weight_kg', null)->json('data.id');
        $this->patchJson('/api/v1/measurements/'.$id, ['waist_cm' => null])->assertUnprocessable();
        $this->getJson('/api/v1/measurements?from=2026-02-01&to=2026-01-01')->assertUnprocessable();
        $this->getJson('/api/v1/measurements?per_page=10000')->assertUnprocessable();
    }

    public function test_all_resources_are_isolated_between_users(): void
    {
        Storage::fake('private');
        $a = $this->owner();
        $b = $this->owner();
        $m = BodyMeasurement::factory()->for($a)->create();
        $g = Goal::factory()->for($a)->create();
        $d = MeasurementDocument::factory()->for($a)->create();
        $this->actingAs($b);
        foreach (['measurements' => $m, 'goals' => $g, 'documents' => $d] as $path => $record) {
            $this->getJson('/api/v1/'.$path)->assertOk()->assertJsonCount(0, 'data');
            $this->getJson('/api/v1/'.$path.'/'.$record->id)->assertForbidden();
            $this->patchJson('/api/v1/'.$path.'/'.$record->id, [])->assertForbidden();
            $this->deleteJson('/api/v1/'.$path.'/'.$record->id)->assertForbidden();
        }
        $this->getJson('/api/v1/documents/'.$d->id.'/download')->assertForbidden();
        $own = BodyMeasurement::factory()->for($b)->create();
        $this->getJson('/api/v1/measurements/compare?first_id='.$m->id.'&second_id='.$own->id)->assertNotFound();
        $this->getJson('/api/v1/dashboard')->assertJsonCount(1, 'data.series')->assertJsonCount(0, 'data.active_goals');
        $this->postJson('/api/v1/documents', ['file' => $this->pdf(), 'body_measurement_id' => $m->id])->assertUnprocessable();
        $mine = MeasurementDocument::factory()->for($b)->create();
        $this->patchJson('/api/v1/documents/'.$mine->id, ['body_measurement_id' => $m->id])->assertUnprocessable();
        $this->postJson('/api/v1/measurements', [...$this->measurement(), 'user_id' => $a->id])->assertCreated();
        $this->assertDatabaseCount('body_measurements', 3);
        $this->assertEquals(2, $b->measurements()->count());
    }

    public function test_private_document_manual_review_download_and_delete(): void
    {
        Storage::fake('private');
        $u = $this->owner();
        $this->actingAs($u);
        $id = $this->postJson('/api/v1/documents', ['file' => $this->pdf()])->assertCreated()->assertJsonPath('data.status', 'review_required')->assertJsonMissingPath('data.storage_path')->json('data.id');
        $doc = MeasurementDocument::findOrFail($id);
        Storage::disk('private')->assertExists($doc->storage_path);
        $this->getJson('/api/v1/documents/'.$id)->assertOk();
        $this->patchJson('/api/v1/documents/'.$id, ['status' => 'completed', 'review_confirmed' => true])->assertUnprocessable();
        $m = BodyMeasurement::factory()->for($u)->create();
        $this->patchJson('/api/v1/documents/'.$id, ['body_measurement_id' => $m->id, 'status' => 'completed'])->assertUnprocessable();
        $this->patchJson('/api/v1/documents/'.$id, ['body_measurement_id' => $m->id, 'status' => 'completed', 'review_confirmed' => true])->assertOk()->assertJsonPath('data.status', 'completed');
        $this->get('/api/v1/documents/'.$id.'/download')->assertOk()->assertDownload('inbody.pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->deleteJson('/api/v1/measurements/'.$m->id)->assertNoContent();
        $this->getJson('/api/v1/documents/'.$id)->assertJsonPath('data.body_measurement_id', null)->assertJsonPath('data.status', 'review_required');
        $this->deleteJson('/api/v1/documents/'.$id)->assertNoContent();
        Storage::disk('private')->assertMissing($doc->storage_path);
    }

    public function test_private_storage_has_no_generic_serving_routes(): void
    {
        $this->assertFalse(Route::has('storage.local'));
        $this->assertFalse(Route::has('storage.local.upload'));
        $this->get('/storage/documents/1/report.pdf')->assertNotFound();
        $this->put('/storage/documents/1/report.pdf', ['content'])->assertNotFound();
    }

    public function test_invalid_files_size_quota_and_upload_status(): void
    {
        Storage::fake('private');
        $this->actingAs($this->owner());
        $this->postJson('/api/v1/documents', ['file' => $this->maliciousFile()])->assertUnprocessable();
        $this->postJson('/api/v1/documents', ['file' => UploadedFile::fake()->create('large.pdf', 10241, 'application/pdf')])->assertUnprocessable();
        $this->postJson('/api/v1/documents', ['file' => UploadedFile::fake()->createWithContent('script.php', "%PDF-1.4\n%%EOF")])->assertUnprocessable();
        $this->postJson('/api/v1/documents', ['file' => $this->pdf(), 'status' => 'completed'])->assertUnprocessable();
        config(['fitos.storage_quota_mb' => 0]);
        $this->postJson('/api/v1/documents', ['file' => $this->pdf()])->assertUnprocessable();
    }

    public static function goalDirections(): array
    {
        return [[80, 75, 74, 120, 100], [70, 80, 75, 50, 50], [75, 75, 75, 100, 100], [75, 75, 76, 0, 0], [80, 75, 82, -40, 0]];
    }

    #[DataProvider('goalDirections')]
    public function test_goal_progress(float $start, float $target, float $current, float $percent, float $bar): void
    {
        $u = $this->owner();
        $this->actingAs($u);
        BodyMeasurement::factory()->for($u)->create(['weight_kg' => $current]);
        $goal = Goal::factory()->for($u)->create(['start_value' => $start, 'target_value' => $target]);
        $this->getJson('/api/v1/goals/'.$goal->id)->assertOk()->assertJsonPath('data.progress.percent', fn ($v) => $v == $percent)->assertJsonPath('data.progress.bar_percent', fn ($v) => $v == $bar);
    }

    public function test_goal_crud_missing_measurement_and_invalid_dates(): void
    {
        $this->actingAs($this->owner());
        $payload = ['title' => 'Peso', 'metric_key' => 'weight_kg', 'start_value' => 80, 'target_value' => 75, 'start_date' => '2026-01-01', 'target_date' => '2026-05-01'];
        $id = $this->postJson('/api/v1/goals', $payload)->assertCreated()->assertJsonPath('data.progress.percent', null)->json('data.id');
        $this->patchJson('/api/v1/goals/'.$id, ['title' => 'Peso revisado', 'status' => 'paused'])->assertOk()->assertJsonPath('data.status', 'paused');
        $this->patchJson('/api/v1/goals/'.$id, ['start_date' => '2027-01-01'])->assertUnprocessable();
        $this->postJson('/api/v1/goals', [...$payload, 'metric_key' => 'invalid'])->assertUnprocessable();
        $this->postJson('/api/v1/goals', [...$payload, 'metric_key' => 'body_fat_percent', 'target_value' => 101])->assertUnprocessable();
        $this->deleteJson('/api/v1/goals/'.$id)->assertNoContent();
    }

    public function test_registration_rejects_weak_and_overlong_unicode_passwords(): void
    {
        foreach (['weak', str_repeat('á', 40).'123'] as $password) {
            $this->postJson('/api/v1/register', ['name' => 'Test','email' => 'password-test@example.test','password' => $password,'password_confirmation' => $password])->assertUnprocessable()->assertJsonValidationErrors('password');
        }
    }
    public function test_anonymous_requests_cannot_access_resources(): void
    {
        foreach (['me','dashboard','measurements','measurements/1','measurements/compare?first_id=1&second_id=2','goals','goals/1','documents','documents/1','documents/1/download'] as $path) {
            $this->getJson('/api/v1/'.$path)->assertUnauthorized();
        }
        foreach (['measurements','goals','documents'] as $path) {
            $this->postJson('/api/v1/'.$path, [])->assertUnauthorized();
        }
    }
    public function test_upload_accepts_real_png_and_jpeg_content(): void
    {
        Storage::fake('private');
        $this->actingAs($this->owner());
        foreach (['png' => 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9Zl1EAAAAASUVORK5CYII=', 'jpg' => '/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAICAgICAgICAgIDAwMDBAYEBAQEBAgGBgUGCQgKCgkICQkKDA8MCgsOCwkJDRENDg8QEBEQCgwSExIQEw8QEBD/2wBDAQMDAwQEBAgEBAgQCwkLEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBD/wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAv/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/8QAFQEBAQAAAAAAAAAAAAAAAAAABQb/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIRAxEAPwC/AB//2Q=='] as $extension => $base64) {
            $path = tempnam(sys_get_temp_dir(), 'fitos-image-');
            file_put_contents($path, base64_decode($base64));
            $file = new UploadedFile($path, 'test.'.$extension, null, null, true);
            $this->postJson('/api/v1/documents', ['file' => $file])->assertCreated()->assertJsonPath('data.mime_type', 'image/'.($extension === 'jpg' ? 'jpeg' : 'png'));
            unlink($path);
        }
    }

    public function test_malformed_types_are_validation_errors_and_metric_changes_revalidate_values(): void
    {
        $this->postJson('/api/v1/login', ['email' => ['invalid'],'password' => 'password'])->assertUnprocessable();
        $u = $this->owner();
        $this->actingAs($u);
        $this->postJson('/api/v1/goals', ['metric_key' => ['weight_kg']])->assertUnprocessable();
        $g = Goal::factory()->for($u)->create(['metric_key' => 'body_fat_percent','start_value' => 0,'target_value' => 20]);
        $this->patchJson('/api/v1/goals/'.$g->id, ['metric_key' => 'weight_kg'])->assertUnprocessable()->assertJsonValidationErrors('start_value');
    }
}
