<?php

namespace App\Services;

use App\Domain\Metrics;
use App\Domain\Nutrition;
use App\Models\FoodIntakeItem;
use App\Models\User;
use App\Models\WorkoutExercise;
use App\Models\WorkoutSet;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PersonalReportService
{
    public const MAX_RECORDS = 5000;

    public function __construct(
        private MeasurementService $measurements,
        private NutritionDiaryService $diary,
        private TrainingAnalyticsService $training,
        private ActivityService $activity,
    ) {
    }

    public function bounds(User $user, array $input): array
    {
        $zone = $user->profile?->timezone ?? 'Europe/Madrid';
        $today = CarbonImmutable::now($zone)->startOfDay();
        if ($input['period'] === 'custom') {
            $from = CarbonImmutable::parse($input['from'], $zone)->startOfDay();
            $end = CarbonImmutable::parse($input['to'], $zone)->startOfDay();
        } else {
            $reference = CarbonImmutable::parse($input['reference_date'], $zone)->startOfDay();
            $from = $input['period'] === 'week' ? $reference->startOfWeek(CarbonImmutable::MONDAY) : $reference->startOfMonth();
            $end = $input['period'] === 'week' ? $from->addDays(6) : $reference->endOfMonth()->startOfDay();
        }
        $to = $end->isAfter($today) ? $today : $end;

        return [
            'kind' => $input['period'], 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'),
            'calendar_end' => $end->format('Y-m-d'), 'days' => (int) $from->diffInDays($to) + 1,
            'in_progress' => $end->isAfter($today), 'timezone' => $zone,
        ];
    }

    public function build(User $user, array $input): array
    {
        $period = $this->bounds($user, $input);
        $alreadyInTransaction = DB::transactionLevel() > 0;
        return DB::transaction(function () use ($user, $period, $alreadyInTransaction) {
            if (DB::getDriverName() === 'pgsql' && ! $alreadyInTransaction) {
                DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ READ ONLY');
            }
            $filters = ['from' => $period['from'], 'to' => $period['to']];
            $start = CarbonImmutable::parse($period['from'], $period['timezone'])->startOfDay()->utc();
            $end = CarbonImmutable::parse($period['to'], $period['timezone'])->startOfDay()->addDay()->utc();
            $bodyQuery = $this->measurements->filter($user->measurements()->getQuery(), $filters, $period['timezone']);
            $intakeQuery = $this->diary->filteredQuery($user, $filters);
            $importQuery = $user->nutritionMealSummaries()->whereBetween('consumed_on', [$period['from'], $period['to']]);
            $sessionQuery = $user->workoutSessions()->where('status', 'completed')->where('started_at', '>=', $start)->where('started_at', '<', $end);
            $exerciseQuery = WorkoutExercise::whereIn('workout_session_id', (clone $sessionQuery)->select('id'));
            $queries = [
                $bodyQuery, $intakeQuery, $importQuery, $sessionQuery, $exerciseQuery,
                FoodIntakeItem::whereIn('food_intake_id', (clone $intakeQuery)->reorder()->select('id')),
                WorkoutSet::whereIn('workout_exercise_id', (clone $exerciseQuery)->select('id')),
                $this->activity->query($user, 'steps', $filters), $this->activity->query($user, 'cardio', $filters), $this->activity->query($user, 'sleep', $filters),
            ];
            $count = 0;
            foreach ($queries as $query) {
                $count += (clone $query)->count();
                if ($count > self::MAX_RECORDS) {
                    throw ValidationException::withMessages(['period' => 'Este intervalo contiene demasiados registros para un informe. Elige uno más corto.']);
                }
            }

            $body = $bodyQuery->orderBy('measured_at')->orderBy('id')->get()->map(function ($row) use ($user, $period) {
                $local = $row->measured_at->setTimezone($period['timezone']);
                $date = $row->measured_on?->format('Y-m-d') ?? $local->format('Y-m-d');
                return [
                    'id' => $row->id, 'date' => $date, 'sort' => $date.'T'.($row->measured_on ? '00:00:00' : $local->format('H:i:s.u')),
                    'source_type' => $row->source_type, 'metrics' => $this->measurements->metrics($row, $user->profile?->height_cm),
                ];
            })->sortBy([['sort', 'asc'], ['id', 'asc']])->values();
            $bodyMetrics = [];
            foreach ([...Metrics::UNITS, 'bmi' => 'kg/m²'] as $key => $unit) {
                $known = $body->filter(fn ($row) => $row['metrics'][$key]['value'] !== null)->values();
                $sample = fn ($row) => $row === null ? null : [
                    'date' => $row['date'], 'value' => $row['metrics'][$key]['value'],
                    'kind' => $row['metrics'][$key]['kind'], 'source_type' => $row['source_type'],
                ];
                $first = $sample($known->first());
                $last = $sample($known->last());
                $bodyMetrics[] = [
                    'key' => $key, 'unit' => $unit, 'samples' => $known->count(), 'recorded_days' => $known->pluck('date')->unique()->count(),
                    'first' => $first, 'last' => $last,
                    'difference' => $known->count() > 1 ? round($last['value'] - $first['value'], 2) : null,
                    'difference_unit' => $unit === '%' ? 'pp' : $unit,
                ];
            }
            $intakes = $intakeQuery->get();
            $imports = $importQuery->orderBy('id')->get();
            $intakesByDate = $intakes->groupBy(fn ($row) => $row->consumed_at->setTimezone($period['timezone'])->format('Y-m-d'));
            $importsByDate = $imports->groupBy(fn ($row) => $row->consumed_on->format('Y-m-d'));
            $bodyByDate = $body->groupBy('date');
            $training = $this->training->analytics($user, $filters);
            $trainingByDate = collect($training['series'])->groupBy(fn ($row) => CarbonImmutable::parse($row['started_at'])->setTimezone($period['timezone'])->format('Y-m-d'));
            $activity = $this->activity->summary($user, $filters);
            $activityByDate = collect($activity['series'])->keyBy('date');
            $days = [];
            for ($date = CarbonImmutable::parse($period['from']); $date->format('Y-m-d') <= $period['to']; $date = $date->addDay()) {
                $key = $date->format('Y-m-d');
                $dailyIntakes = $intakesByDate->get($key, collect());
                $dailyImports = $importsByDate->get($key, collect());
                $records = $dailyIntakes->count() + $dailyImports->count();
                $dailyBody = $bodyByDate->get($key, collect());
                $weight = $dailyBody->filter(fn ($row) => $row['metrics']['weight_kg']['value'] !== null)->last();
                $activityDay = $activityByDate->get($key);
                $sessions = $trainingByDate->get($key, collect())->count();
                $hasData = $dailyBody->isNotEmpty() || $records > 0 || $sessions > 0 || $activityDay['steps'] !== null || $activityDay['cardio_duration_seconds'] !== null || $activityDay['sleep_duration_seconds'] !== null;
                $days[] = [
                    'date' => $key, 'has_data' => $hasData, 'weight_kg' => $weight['metrics']['weight_kg']['value'] ?? null,
                    'measurement_count' => $dailyBody->count(), 'nutrition_records' => $records,
                    'nutrition' => $this->diary->totals($dailyIntakes, $dailyImports)['values'],
                    'completed_sessions' => $sessions, 'steps' => $activityDay['steps'],
                    'cardio_minutes' => $activityDay['cardio_duration_seconds'] === null ? null : round($activityDay['cardio_duration_seconds'] / 60, 2),
                    'sleep_hours' => $activityDay['sleep_duration_seconds'] === null ? null : round($activityDay['sleep_duration_seconds'] / 3600, 2),
                ];
            }
            $recorded = collect($days)->where('nutrition_records', '>', 0);
            $nutrients = [];
            foreach (Nutrition::FIELDS as $field => $precision) {
                $known = $recorded->filter(fn ($day) => $day['nutrition'][$field] !== null);
                $sum = $known->sum(fn ($day) => $day['nutrition'][$field]);
                $nutrients[$field] = [
                    'known_days' => $known->count(), 'total' => $recorded->isNotEmpty() && $known->count() === $recorded->count() ? round($sum, $precision) : null,
                    'average' => $known->isEmpty() ? null : round($sum / $known->count(), $precision),
                ];
            }
            $report = [
                'schema_version' => 1, 'owner_name' => $user->name, 'period' => $period,
                'preferences' => ['unit_system' => $user->profile?->unit_system ?? 'metric', 'date_format' => $user->profile?->date_format ?? 'DD/MM/YYYY'],
                'coverage' => ['recorded_days' => collect($days)->where('has_data', true)->count(), 'total_days' => $period['days']],
                'body' => ['records' => $body->count(), 'recorded_days' => $body->pluck('date')->unique()->count(), 'sources' => $body->countBy('source_type')->sortKeys()->all(), 'metrics' => $bodyMetrics],
                'training' => [...$training['summary'], 'volume_complete' => $training['summary']['completed_working_sets'] > 0 && $training['summary']['unknown_volume_sets'] === 0],
                'nutrition' => ['recorded_days' => $recorded->count(), 'missing_days' => $period['days'] - $recorded->count(), 'intakes' => $intakes->count(), 'imported_meals' => $imports->count(), 'nutrients' => $nutrients],
                'activity' => ['steps' => $activity['steps'], 'cardio' => $activity['cardio'], 'sleep' => $activity['sleep']],
                'days' => $days,
                'methodology' => [
                    'Las fechas se interpretan en la zona horaria indicada. Las semanas empiezan en lunes; los períodos actuales terminan hoy.',
                    'Composición: primera y última muestra válida por métrica dentro del período. La variación requiere al menos dos muestras; el porcentaje de grasa cambia en puntos porcentuales.',
                    'El IMC se calcula con la altura actual del perfil. Masa grasa y masa libre de grasa pueden estimarse a partir de peso y porcentaje de grasa; se identifica su procedencia.',
                    'Entrenamiento: solo sesiones completadas y series de trabajo realizadas. Volumen conocido = carga externa × repeticiones; las series con carga o repeticiones desconocidas quedan excluidas del volumen.',
                    'Nutrición: snapshots de ingestas y resúmenes CSV. Un nutriente ausente hace desconocido el total del día. La media usa solo días registrados con ese nutriente completo; no equivale a toda la ingesta real.',
                    'Actividad: pasos por fecha local, cardio por fecha de inicio y sueño por fecha de fin. Los registros de sueño se suman como se introdujeron, aunque se solapen. La distancia requiere un valor en cada sesión de cardio.',
                    'Los días sin registros no se cuentan como cero. Los valores cero introducidos expresamente se conservan. La tabla diaria muestra solo días con algún registro.',
                    'Informe descriptivo de registros personales. La bioimpedancia ofrece estimaciones; las variaciones no constituyen diagnósticos ni recomendaciones automáticas.',
                ],
            ];
            $report['digest'] = hash('sha256', json_encode($report, JSON_THROW_ON_ERROR));
            $report['generated_at'] = CarbonImmutable::now()->utc()->toISOString();

            return $report;
        });
    }
}
