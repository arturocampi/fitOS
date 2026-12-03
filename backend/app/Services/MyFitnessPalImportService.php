<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MyFitnessPalImportService
{
    public function __construct(private MyFitnessPalCsvParser $parser, private MeasurementService $measurements)
    {
    }

    public function preview(User $user, array $files, string $unit): array
    {
        $timezone = $user->profile?->timezone ?? 'Europe/Madrid';
        $parsed = $this->parser->parse($files, $unit, $timezone);
        $expires = now()->addMinutes(30);
        $token = Crypt::encryptString(json_encode([
            'user_id' => $user->id,
            'digest' => $this->digest($files),
            'weight_unit' => $unit,
            'timezone' => $timezone,
            'expires' => $expires->getTimestamp(),
        ], JSON_THROW_ON_ERROR));

        return [
            ...$this->report($parsed, $this->classify($user, $parsed['records'], $timezone)),
            'preview_token' => $token,
            'expires_at' => $expires->toISOString(),
            'weight_unit' => $unit,
            'timezone' => $timezone,
        ];
    }

    public function confirm(User $user, array $files, string $unit, string $token): array
    {
        try {
            $payload = json_decode(Crypt::decryptString($token), true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException $exception) {
            throw ValidationException::withMessages(['preview_token' => 'La previsualización no es válida. Vuelve a revisar los archivos.']);
        }
        $timezone = $user->profile?->timezone ?? 'Europe/Madrid';
        if (($payload['user_id'] ?? null) !== $user->id
            || ($payload['expires'] ?? 0) < now()->getTimestamp()
            || ($payload['weight_unit'] ?? null) !== $unit
            || ($payload['timezone'] ?? null) !== $timezone
            || ! hash_equals($payload['digest'] ?? '', $this->digest($files))) {
            throw ValidationException::withMessages(['preview_token' => 'Los archivos, la unidad o la zona han cambiado, o la previsualización ha caducado. Vuelve a previsualizar.']);
        }
        $parsed = $this->parser->parse($files, $unit, $timezone);

        return DB::transaction(function () use ($user, $parsed, $timezone) {
            // Serializa confirmaciones simultáneas y vuelve a comprobar conflictos.
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $classified = $this->classify($user, $parsed['records'], $timezone);
            foreach ($classified as $row) {
                if ($row['status'] !== 'new') {
                    continue;
                }
                if ($row['type'] === 'weight') {
                    $user->measurements()->create([
                        'measured_on' => $row['date'],
                        // Anclaje interno para consultas históricas; la hora no procede del CSV.
                        'measured_at' => CarbonImmutable::parse($row['date'].' 00:00:00', $timezone)->utc(),
                        'weight_kg' => $row['weight_kg'],
                        'source_type' => 'myfitnesspal_csv',
                        'mfp_import_key' => $row['source_key'],
                    ]);
                } else {
                    $user->nutritionMealSummaries()->create([
                        'consumed_on' => $row['date'],
                        'source_key' => $row['source_key'],
                        'meal_name' => $row['meal_name'],
                        'meal_type' => $row['meal_type'],
                        'notes' => $row['notes'],
                        ...$row['nutrition'],
                    ]);
                }
            }

            return [...$this->report($parsed, $classified), 'imported' => count(array_filter($classified, fn ($row) => $row['status'] === 'new'))];
        });
    }

    private function classify(User $user, array $records, string $timezone): array
    {
        $dates = array_column($records, 'date');
        $from = min($dates);
        $to = max($dates);
        $weights = $this->measurements->filter($user->measurements()->getQuery(), ['from' => $from, 'to' => $to], $timezone)
            ->whereNotNull('weight_kg')->get()
            ->groupBy(fn ($weight) => $weight->measured_on?->format('Y-m-d') ?? $weight->measured_at->setTimezone($timezone)->format('Y-m-d'));
        $summaries = $user->nutritionMealSummaries()->whereBetween('consumed_on', [$from, $to])->get()->keyBy('source_key');
        $intakes = app(NutritionDiaryService::class)->filteredQuery($user, ['from' => $from, 'to' => $to])->get()
            ->groupBy(fn ($intake) => $intake->consumed_at->setTimezone($timezone)->format('Y-m-d').'|'.$intake->meal_type);

        return array_map(function (array $row) use ($weights, $summaries, $intakes) {
            $status = 'new';
            $reason = null;
            if ($row['type'] === 'weight' && $weights->has($row['date'])) {
                $same = $weights[$row['date']]->contains(fn ($weight) => abs($weight->weight_kg - $row['weight_kg']) < 0.005);
                $status = $same ? 'duplicate' : 'conflict';
                $reason = $same ? 'Ya existe este peso en la fecha.' : 'Ya hay un peso diferente en esa fecha; se conserva el registro existente.';
            } elseif ($row['type'] === 'nutrition') {
                $existing = $summaries->get($row['source_key']);
                if ($existing) {
                    $same = $existing->notes === $row['notes'];
                    foreach ($row['nutrition'] as $field => $value) {
                        $same = $same && ($existing->{$field} === null ? $value === null : $value !== null && abs($existing->{$field} - $value) < 0.0005);
                    }
                    $status = $same ? 'duplicate' : 'conflict';
                    $reason = $same ? 'Este resumen ya está importado.' : 'El resumen ha cambiado; se conserva el existente. Elimínalo del diario si quieres sustituirlo.';
                } elseif ($intakes->has($row['date'].'|'.$row['meal_type'])) {
                    $status = 'conflict';
                    $reason = 'Ya hay ingestas de ese tipo y fecha en FitOS; se omite para evitar contabilizarlas dos veces.';
                }
            }

            return [...$row, 'status' => $status, 'reason' => $reason];
        }, $records);
    }

    private function report(array $parsed, array $rows): array
    {
        return [
            'files' => $parsed['files'],
            'counts' => [
                'new' => count(array_filter($rows, fn ($row) => $row['status'] === 'new')),
                'duplicate' => count(array_filter($rows, fn ($row) => $row['status'] === 'duplicate')),
                'conflict' => count(array_filter($rows, fn ($row) => $row['status'] === 'conflict')),
                'repeated_rows' => $parsed['repeated_rows'],
                'weights' => count(array_filter($rows, fn ($row) => $row['type'] === 'weight')),
                'meals' => count(array_filter($rows, fn ($row) => $row['type'] === 'nutrition')),
            ],
            'rows' => $rows,
            'total_rows' => count($rows),
        ];
    }

    private function digest(array $files): string
    {
        return hash('sha256', implode('|', array_map(fn ($file) => hash_file('sha256', $file->getRealPath()), $files)));
    }
}
