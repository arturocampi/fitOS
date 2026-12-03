<?php

namespace App\Services;

use App\Models\SleepLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ActivityService
{
    public function query(User $user, string $kind, array $filters = []): Builder
    {
        $relation = match ($kind) {
            'steps' => 'dailyStepLogs', 'cardio' => 'cardioSessions', 'sleep' => 'sleepLogs',
        };
        $column = match ($kind) {
            'steps' => 'logged_on', 'cardio' => 'started_at', 'sleep' => 'ended_at',
        };
        $timezone = $user->profile?->timezone ?? 'Europe/Madrid';
        $query = $user->{$relation}()->getQuery();
        if (! empty($filters['from'])) {
            $query->where($column, '>=', $kind === 'steps' ? $filters['from'] : CarbonImmutable::parse($filters['from'].' 00:00:00', $timezone)->utc());
        }
        if (! empty($filters['to'])) {
            if ($kind === 'steps') {
                $query->where($column, '<=', $filters['to']);
            } else {
                $query->where($column, '<', CarbonImmutable::parse($filters['to'].' 00:00:00', $timezone)->addDay()->utc());
            }
        }

        return $query->orderByDesc($column)->orderByDesc('id');
    }

    public function create(User $user, string $kind, array $data): Model
    {
        return DB::transaction(function () use ($user, $kind, $data) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $query = $this->query($user, $kind);
            if ($kind !== 'steps' && ($existing = (clone $query)->where('client_request_id', $data['client_request_id'])->first())) {
                return $existing;
            }
            $data = $this->normalize($data);
            $this->validateState($user, $kind, $data);

            return $query->create([...$data, 'user_id' => $user->id, 'source_type' => 'manual']);
        });
    }

    public function update(Model $record, string $kind, array $data): Model
    {
        return DB::transaction(function () use ($record, $kind, $data) {
            $user = User::whereKey($record->user_id)->lockForUpdate()->firstOrFail();
            $record->refresh();
            $data = $this->normalize($data);
            $this->validateState($user, $kind, array_replace($record->getAttributes(), $data), $record->id);
            $record->update($data);

            return $record;
        });
    }

    private function normalize(array $data): array
    {
        foreach (['started_at', 'ended_at'] as $key) {
            if (isset($data[$key])) {
                $data[$key] = CarbonImmutable::parse($data[$key])->utc();
            }
        }

        return $data;
    }

    private function validateState(User $user, string $kind, array $data, ?int $except = null): void
    {
        if ($kind === 'steps') {
            if ($user->dailyStepLogs()->where('logged_on', $data['logged_on'])->when($except, fn ($q) => $q->whereKeyNot($except))->exists()) {
                throw ValidationException::withMessages(['logged_on' => 'Ya hay un registro de pasos para este día. Edítalo para cambiarlo.']);
            }
            return;
        }
        $start = CarbonImmutable::parse($data['started_at']);
        if ($kind === 'cardio') {
            if ($start->addSeconds((int) $data['duration_seconds'])->isFuture()) {
                throw ValidationException::withMessages(['duration_seconds' => 'El cardio registrado debe haber finalizado.']);
            }
            $average = $data['average_heart_rate'] ?? null;
            $maximum = $data['maximum_heart_rate'] ?? null;
            if ($average !== null && $maximum !== null && $average > $maximum) {
                throw ValidationException::withMessages(['maximum_heart_rate' => 'El pulso máximo no puede ser menor que el medio.']);
            }
        } else {
            $seconds = CarbonImmutable::parse($data['ended_at'])->getTimestamp() - $start->getTimestamp();
            if ($seconds < 60 || $seconds > 86400) {
                throw ValidationException::withMessages(['ended_at' => 'El fin debe ser posterior al inicio, con una duración entre un minuto y 24 horas.']);
            }
        }
    }

    public function summary(User $user, array $filters): array
    {
        $timezone = $user->profile?->timezone ?? 'Europe/Madrid';
        $steps = $this->query($user, 'steps', $filters)->get();
        $cardio = $this->query($user, 'cardio', $filters)->get();
        $sleep = $this->query($user, 'sleep', $filters)->get();
        $stepsByDay = $steps->keyBy(fn ($log) => $log->logged_on->format('Y-m-d'));
        $cardioByDay = $cardio->groupBy(fn ($log) => $log->started_at->setTimezone($timezone)->format('Y-m-d'));
        $sleepByDay = $sleep->groupBy(fn ($log) => $log->ended_at->setTimezone($timezone)->format('Y-m-d'));
        $totalSteps = $steps->isEmpty() ? null : (int) $steps->sum('steps');
        $sleepSeconds = $sleep->isEmpty() ? null : (int) $sleep->sum(fn (SleepLog $log) => $log->durationSeconds());
        $distance = fn ($logs) => $logs->isNotEmpty() && $logs->every(fn ($log) => $log->distance_km !== null) ? round($logs->sum('distance_km'), 3) : null;
        $days = [];
        for ($day = CarbonImmutable::parse($filters['from']); $day->format('Y-m-d') <= $filters['to']; $day = $day->addDay()) {
            $date = $day->format('Y-m-d');
            $cardioDay = $cardioByDay->get($date, collect());
            $sleepDay = $sleepByDay->get($date, collect());
            $days[] = [
                'date' => $date,
                'steps' => $stepsByDay->get($date)?->steps,
                'cardio_duration_seconds' => $cardioDay->isEmpty() ? null : (int) $cardioDay->sum('duration_seconds'),
                'cardio_distance_km' => $distance($cardioDay),
                'sleep_duration_seconds' => $sleepDay->isEmpty() ? null : (int) $sleepDay->sum(fn (SleepLog $log) => $log->durationSeconds()),
            ];
        }

        return [
            'from' => $filters['from'], 'to' => $filters['to'], 'timezone' => $timezone,
            'steps' => ['recorded_days' => $steps->count(), 'total_steps' => $totalSteps, 'average_steps' => $steps->isEmpty() ? null : round($totalSteps / $steps->count(), 2)],
            'cardio' => ['sessions' => $cardio->count(), 'total_duration_seconds' => $cardio->isEmpty() ? null : (int) $cardio->sum('duration_seconds'), 'total_distance_km' => $distance($cardio), 'known_distance_sessions' => $cardio->whereNotNull('distance_km')->count()],
            'sleep' => ['logs' => $sleep->count(), 'recorded_days' => $sleepByDay->count(), 'total_duration_seconds' => $sleepSeconds, 'average_hours_per_recorded_day' => $sleepByDay->isEmpty() ? null : round($sleepSeconds / 3600 / $sleepByDay->count(), 2)],
            'series' => $days,
        ];
    }
}
