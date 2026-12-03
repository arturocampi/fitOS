<?php

namespace Tests\Feature;

use App\Contracts\MeasurementExtractionService;
use App\Data\MeasurementExtraction;
use App\Models\BodyMeasurement;
use App\Models\MeasurementDocument;
use App\Models\User;
use App\Services\ArboleafReportParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\ArboleafPdfFixture;
use Tests\TestCase;

class DocumentImportTest extends TestCase
{
    use RefreshDatabase;

    private function document(User $user): MeasurementDocument
    {
        Storage::fake('private');
        Storage::disk('private')->put('test.pdf', 'test document content');

        return MeasurementDocument::factory()->for($user)->create(['storage_path' => 'test.pdf', 'mime_type' => 'application/pdf', 'sha256' => hash('sha256', 'test document content')]);
    }

    private function extraction(): MeasurementExtraction
    {
        return (new ArboleafReportParser())->parse('composicion corporal BMR LBM visceral PBF', ArboleafPdfFixture::cells());
    }

    private function stubExtraction(): void
    {
        $this->mock(MeasurementExtractionService::class)->shouldReceive('extract')->andReturn($this->extraction());
    }

    private function payload(string $token): array
    {
        return [...$this->extraction()->values, 'preview_token' => $token, 'review_confirmed' => true, 'measured_at' => '2026-01-15T08:45:00+01:00'];
    }

    public function test_real_local_ocr_reads_a_synthetic_pdf_and_preview_does_not_write_measurements(): void
    {
        if (! function_exists('imagecrop') || ! is_executable('/usr/bin/tesseract')) {
            $this->markTestSkipped('OCR real requiere las dependencias de Docker.');
        }
        Storage::fake('private');
        $user = User::factory()->create();
        $this->actingAs($user);
        $file = UploadedFile::fake()->createWithContent('synthetic-arboleaf.pdf', ArboleafPdfFixture::pdf());
        $id = $this->post('/api/v1/documents', ['file' => $file], ['Accept' => 'application/json'])->assertCreated()->json('data.id');
        $this->postJson('/api/v1/documents/'.$id.'/extraction')->assertOk()
            ->assertJsonPath('data.method', 'local_ocr')
            ->assertJsonPath('data.measured_local', '2026-01-15T08:45')
            ->assertJsonPath('data.values.weight_kg', 86.4)
            ->assertJsonPath('data.values.skeletal_muscle_kg', 36.2)
            ->assertJsonPath('data.values.body_fat_percent', 22.5)
            ->assertJsonPath('data.values.body_water_kg', null)
            ->assertJsonPath('data.evidence.body_water_kg.status', 'unit_mismatch')
            ->assertJsonMissingPath('data.storage_path');
        $this->assertDatabaseCount('body_measurements', 0);
        $this->assertDatabaseHas('measurement_documents', ['id' => $id, 'status' => 'review_required']);
    }

    public function test_confirmed_review_is_atomic_links_the_document_and_is_idempotent(): void
    {
        $user = User::factory()->create();
        $document = $this->document($user);
        $this->actingAs($user);
        $this->stubExtraction();
        $token = $this->postJson('/api/v1/documents/'.$document->id.'/extraction')->assertOk()->json('data.preview_token');
        $payload = $this->payload($token);
        $payload['weight_kg'] = 86.5; // Corrección explícita del usuario en el borrador.
        $response = $this->postJson('/api/v1/documents/'.$document->id.'/import', $payload)->assertCreated()
            ->assertJsonPath('data.measurement.weight_kg', 86.5)
            ->assertJsonPath('data.measurement.source_type', 'report')
            ->assertJsonPath('data.measurement.measured_at', '2026-01-15T07:45:00.000000Z')
            ->assertJsonPath('data.document.status', 'completed');
        $measurementId = $response->json('data.measurement.id');
        $this->postJson('/api/v1/documents/'.$document->id.'/import', $payload)->assertOk()
            ->assertJsonPath('data.created', false)->assertJsonPath('data.measurement.id', $measurementId);
        $this->assertDatabaseCount('body_measurements', 1);
        $this->assertDatabaseHas('measurement_documents', ['id' => $document->id, 'body_measurement_id' => $measurementId]);
        $this->postJson('/api/v1/documents/'.$document->id.'/import', [...$payload, 'weight_kg' => 99])->assertUnprocessable();
        $this->assertDatabaseHas('body_measurements', ['id' => $measurementId, 'weight_kg' => 86.5]);
    }

    public function test_existing_measurements_are_reused_only_if_values_match_and_never_overwritten(): void
    {
        $user = User::factory()->create();
        $document = $this->document($user);
        $this->actingAs($user);
        $this->stubExtraction();
        $token = $this->postJson('/api/v1/documents/'.$document->id.'/extraction')->assertOk()->json('data.preview_token');
        $measurement = BodyMeasurement::factory()->for($user)->create([...$this->extraction()->values, 'measured_at' => '2026-01-15T07:45:00Z']);
        $this->postJson('/api/v1/documents/'.$document->id.'/import', [...$this->payload($token), 'weight_kg' => 90])->assertUnprocessable();
        $this->postJson('/api/v1/documents/'.$document->id.'/import', $this->payload($token))->assertOk()
            ->assertJsonPath('data.created', false)->assertJsonPath('data.measurement.id', $measurement->id);
        $this->assertDatabaseCount('body_measurements', 1);
    }

    public function test_previously_linked_weight_can_be_completed_only_after_explicit_confirmation(): void
    {
        $user = User::factory()->create();
        $document = $this->document($user);
        $measurement = BodyMeasurement::factory()->for($user)->create([
            ...array_fill_keys(array_keys($this->extraction()->values), null),
            'weight_kg' => 86.4, 'source_type' => 'manual', 'measured_on' => '2026-01-15',
            'measured_at' => '2026-01-14T23:00:00Z', 'notes' => 'Conservar estas notas',
        ]);
        $document->update(['body_measurement_id' => $measurement->id, 'status' => 'completed']);
        $this->actingAs($user);
        $this->stubExtraction();
        $preview = $this->postJson('/api/v1/documents/'.$document->id.'/extraction')->assertOk()
            ->assertJsonPath('data.linked_measurement_values.skeletal_muscle_kg', null);
        $payload = $this->payload($preview->json('data.preview_token'));
        $this->postJson('/api/v1/documents/'.$document->id.'/import', $payload)->assertUnprocessable();
        $this->postJson('/api/v1/documents/'.$document->id.'/import', [...$payload, 'complete_linked' => true])->assertOk()
            ->assertJsonPath('data.updated', true)->assertJsonPath('data.created', false)
            ->assertJsonPath('data.measurement.id', $measurement->id)
            ->assertJsonPath('data.measurement.skeletal_muscle_kg', 36.2)
            ->assertJsonPath('data.measurement.notes', 'Conservar estas notas')
            ->assertJsonPath('data.measurement.measurement_date', '2026-01-15');
        $this->postJson('/api/v1/documents/'.$document->id.'/import', [...$payload, 'complete_linked' => true, 'weight_kg' => 90])->assertUnprocessable();
        $this->assertDatabaseCount('body_measurements', 1);
        $this->getJson('/api/v1/measurements')->assertOk()->assertJsonPath('data.0.linked_documents.0.id', $document->id);
    }

    public function test_reuploading_identical_pdf_links_the_previous_measurement_and_remains_private(): void
    {
        $user = User::factory()->create();
        $document = $this->document($user);
        $this->actingAs($user);
        $this->stubExtraction();
        $token = $this->postJson('/api/v1/documents/'.$document->id.'/extraction')->assertOk()->json('data.preview_token');
        $id = $this->postJson('/api/v1/documents/'.$document->id.'/import', $this->payload($token))->assertCreated()->json('data.measurement.id');
        $copy = MeasurementDocument::factory()->for($user)->create(['storage_path' => 'test.pdf', 'sha256' => $document->sha256]);
        $newToken = $this->postJson('/api/v1/documents/'.$copy->id.'/extraction')->assertOk()->json('data.preview_token');
        $this->postJson('/api/v1/documents/'.$copy->id.'/import', $this->payload($newToken))->assertOk()
            ->assertJsonPath('data.created', false)->assertJsonPath('data.measurement.id', $id);
        $this->assertDatabaseCount('body_measurements', 1);
        $this->assertDatabaseHas('measurement_documents', ['id' => $copy->id, 'body_measurement_id' => $id]);
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/v1/measurements')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_preview_token_requires_consent_and_matches_owner_document_timezone_expiry_and_content(): void
    {
        $user = User::factory()->create();
        $user->profile()->create(['timezone' => 'Europe/Madrid']);
        $document = $this->document($user);
        $otherDocument = MeasurementDocument::factory()->for($user)->create(['storage_path' => 'test.pdf', 'sha256' => $document->sha256]);
        $this->actingAs($user);
        $this->stubExtraction();
        $token = $this->postJson('/api/v1/documents/'.$document->id.'/extraction')->assertOk()->json('data.preview_token');
        $this->postJson('/api/v1/documents/'.$document->id.'/import', [...$this->payload($token), 'review_confirmed' => false])->assertUnprocessable();
        $this->postJson('/api/v1/documents/'.$document->id.'/import', $this->payload('invalid'))->assertUnprocessable();
        $this->postJson('/api/v1/documents/'.$otherDocument->id.'/import', $this->payload($token))->assertUnprocessable();
        $user->profile()->update(['timezone' => 'UTC']);
        $user->unsetRelation('profile');
        $this->postJson('/api/v1/documents/'.$document->id.'/import', $this->payload($token))->assertUnprocessable();
        $user->profile()->update(['timezone' => 'Europe/Madrid']);
        $user->unsetRelation('profile');
        Storage::disk('private')->put('test.pdf', 'changed');
        $this->postJson('/api/v1/documents/'.$document->id.'/import', $this->payload($token))->assertUnprocessable();
        Storage::disk('private')->put('test.pdf', 'test document content');
        $this->travel(31)->minutes();
        $this->postJson('/api/v1/documents/'.$document->id.'/import', $this->payload($token))->assertUnprocessable();
        $this->assertDatabaseCount('body_measurements', 0);
    }

    public function test_invalid_reviewed_values_are_rejected(): void
    {
        $user = User::factory()->create();
        $document = $this->document($user);
        $this->actingAs($user);
        $this->stubExtraction();
        $token = $this->postJson('/api/v1/documents/'.$document->id.'/extraction')->assertOk()->json('data.preview_token');
        foreach ([['weight_kg' => -1], ['body_fat_percent' => 101], ['measured_at' => '2099-01-01T08:00:00Z'], ['measured_at' => '2026-01-15T08:45:00']] as $invalid) {
            $this->postJson('/api/v1/documents/'.$document->id.'/import', [...$this->payload($token), ...$invalid])->assertUnprocessable();
        }
        $this->postJson('/api/v1/documents/'.$document->id.'/import', [...array_fill_keys(array_keys($this->extraction()->values), null), 'preview_token' => $token, 'review_confirmed' => true, 'measured_at' => '2026-01-15T08:45:00Z'])->assertUnprocessable();
        $this->assertDatabaseCount('body_measurements', 0);
    }

    public function test_foreign_and_anonymous_requests_cannot_read_or_import_documents(): void
    {
        $owner = User::factory()->create();
        $document = $this->document($owner);
        $this->postJson('/api/v1/documents/'.$document->id.'/extraction')->assertUnauthorized();
        $this->postJson('/api/v1/documents/'.$document->id.'/import')->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->postJson('/api/v1/documents/'.$document->id.'/extraction')->assertForbidden();
        $this->postJson('/api/v1/documents/'.$document->id.'/import', $this->payload('token'))->assertForbidden();
    }

    public function test_invalid_pdf_non_pdf_and_missing_files_return_controlled_errors(): void
    {
        $user = User::factory()->create();
        $document = $this->document($user);
        $this->actingAs($user);
        $this->postJson('/api/v1/documents/'.$document->id.'/extraction')->assertUnprocessable();
        $document->update(['mime_type' => 'image/png']);
        $this->postJson('/api/v1/documents/'.$document->id.'/extraction')->assertUnprocessable();
        Storage::disk('private')->delete('test.pdf');
        $this->postJson('/api/v1/documents/'.$document->id.'/extraction')->assertUnprocessable();
    }
}
