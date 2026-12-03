<?php

namespace App\Services;

use App\Contracts\MeasurementExtractionService;
use App\Domain\Metrics;
use App\Models\BodyMeasurement;
use App\Models\MeasurementDocument;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DocumentImportService
{
    public function __construct(private MeasurementExtractionService $extractor, private MeasurementService $measurements)
    {
    }

    public function preview(User $user, MeasurementDocument $document): array
    {
        $extraction = $this->extractor->extract($document);
        $timezone = $user->profile?->timezone ?? 'Europe/Madrid';
        $expires = now()->addMinutes(30);
        $sameDay = $extraction->measuredLocal
            ? $this->measurements->filter($user->measurements()->getQuery(), ['from' => substr($extraction->measuredLocal, 0, 10), 'to' => substr($extraction->measuredLocal, 0, 10)], $timezone)->count()
            : 0;

        return [
            'document_id' => $document->id,
            'template' => $extraction->template,
            'method' => 'local_ocr',
            'measured_local' => $extraction->measuredLocal,
            'timezone' => $timezone,
            'values' => $extraction->values,
            'evidence' => $extraction->evidence,
            'warnings' => $extraction->warnings,
            'same_day_measurements' => $sameDay,
            'linked_measurement_id' => $document->body_measurement_id,
            'linked_measurement_values' => $document->body_measurement_id ? $user->measurements()->find($document->body_measurement_id)?->only(array_keys(Metrics::UNITS)) : null,
            'expires_at' => $expires->toISOString(),
            'preview_token' => Crypt::encryptString(json_encode([
                'purpose' => 'document_import', 'user_id' => $user->id, 'document_id' => $document->id,
                'sha256' => $document->sha256, 'timezone' => $timezone, 'expires' => $expires->getTimestamp(),
            ], JSON_THROW_ON_ERROR)),
        ];
    }

    public function confirm(User $user, MeasurementDocument $document, array $data): array
    {
        try {
            $preview = json_decode(Crypt::decryptString($data['preview_token']), true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException $exception) {
            throw ValidationException::withMessages(['preview_token' => 'La lectura previa no es válida. Vuelve a leer el PDF.']);
        }
        $path = Storage::disk('private')->path($document->storage_path);
        if (($preview['purpose'] ?? null) !== 'document_import' || ($preview['user_id'] ?? null) !== $user->id
            || ($preview['document_id'] ?? null) !== $document->id || ($preview['sha256'] ?? null) !== $document->sha256
            || ($preview['timezone'] ?? null) !== ($user->profile?->timezone ?? 'Europe/Madrid')
            || ($preview['expires'] ?? 0) < now()->getTimestamp()
            || ! is_file($path) || ! hash_equals($document->sha256, hash_file('sha256', $path))) {
            throw ValidationException::withMessages(['preview_token' => 'La lectura ha caducado o han cambiado el documento o la zona. Vuelve a leer el PDF.']);
        }
        $values = array_fill_keys(array_keys(Metrics::UNITS), null);
        foreach (array_keys($values) as $field) {
            if (isset($data[$field])) {
                $values[$field] = (float) $data[$field];
            }
        }
        $instant = CarbonImmutable::parse($data['measured_at'])->utc();

        return DB::transaction(function () use ($user, $document, $data, $values, $instant) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $document = $user->documents()->whereKey($document->id)->lockForUpdate()->firstOrFail();
            $linkedId = $document->body_measurement_id ?? $user->documents()->where('sha256', $document->sha256)->whereNotNull('body_measurement_id')->value('body_measurement_id');
            $updated = false;
            if ($linkedId) {
                $measurement = $user->measurements()->findOrFail($linkedId);
                $timezone = $user->profile?->timezone ?? 'Europe/Madrid';
                $sameDate = ($measurement->measured_on?->format('Y-m-d') ?? $measurement->measured_at->setTimezone($timezone)->format('Y-m-d')) === $instant->setTimezone($timezone)->format('Y-m-d');
                $missing = [];
                $conflicting = false;
                foreach ($values as $field => $value) {
                    if ($value === null) {
                        continue;
                    }
                    if ($measurement->{$field} === null) {
                        $missing[$field] = $value;
                    } elseif (abs($measurement->{$field} - $value) >= 0.005) {
                        $conflicting = true;
                    }
                }
                $completing = (bool) ($data['complete_linked'] ?? false);
                if ($conflicting || (! $measurement->measured_at->equalTo($instant) && ! ($completing && $sameDate))) {
                    throw ValidationException::withMessages(['document' => 'Este informe ya tiene una medición vinculada con otros datos. Revísala desde Mi cuerpo; no se ha creado ni sobrescrito otra medición.']);
                }
                if ($missing) {
                    if (! $completing) {
                        throw ValidationException::withMessages(['complete_linked' => 'Confirma que quieres completar los campos vacíos de la medición vinculada con los datos revisados del PDF.']);
                    }
                    $measurement->update($missing);
                    $updated = true;
                }
                $created = false;
            } else {
                $existing = $user->measurements()->whereNull('measured_on')->where('measured_at', $instant)->get();
                $measurement = $existing->first(fn ($record) => $this->matches($record, $values));
                if (! $measurement && $existing->isNotEmpty()) {
                    throw ValidationException::withMessages(['measured_at' => 'Ya hay una medición con datos distintos en ese instante. Usa la vinculación manual para revisar el registro existente.']);
                }
                $created = $measurement === null;
                if ($created) {
                    $measurement = $user->measurements()->create([
                        ...$values, 'measured_at' => $instant, 'source_type' => 'report', 'notes' => $data['notes'] ?? null,
                    ]);
                }
            }
            $document->update(['body_measurement_id' => $measurement->id, 'status' => 'completed']);

            return ['measurement' => $measurement, 'document' => $document, 'created' => $created, 'updated' => $updated];
        });
    }

    private function matches(BodyMeasurement $measurement, array $values): bool
    {
        foreach ($values as $field => $value) {
            if ($value !== null && ($measurement->{$field} === null || abs($measurement->{$field} - $value) >= 0.005)) {
                return false;
            }
        }

        return true;
    }
}
