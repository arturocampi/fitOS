<?php

namespace App\Http\Requests;

use App\Domain\Metrics;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! $this->route('goal') || $this->user()->can('update', $this->route('goal'));
    }

    protected function prepareForValidation(): void
    {
        if ($this->route('goal') && $this->has('metric_key')) {
            foreach (['start_value', 'target_value'] as $key) {
                if (!$this->exists($key)) {
                    $this->merge([$key => $this->route('goal')->$key]);
                }
            }
        }
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';
        $metric = $this->input('metric_key', $this->route('goal')?->metric_key);
        $range = Metrics::rules()[is_string($metric) ? $metric : ''] ?? ['numeric', 'min:0', 'max:1000'];

        return ['title' => [$required, 'string', 'max:150'], 'metric_key' => [$required, Rule::in(array_keys(Metrics::UNITS))],
            'start_value' => [$required, ...array_diff($range, ['nullable'])], 'target_value' => [$required, ...array_diff($range, ['nullable'])],
            'start_date' => [$required, 'date_format:Y-m-d', 'after_or_equal:1900-01-01'],
            'target_date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['sometimes', Rule::in(['active', 'completed', 'paused'])]];
    }

    public function after(): array
    {
        return [function ($v) {
            $goal = $this->route('goal');
            $start = $this->input('start_date', $goal?->start_date?->format('Y-m-d'));
            $end = $this->input('target_date', $goal?->target_date?->format('Y-m-d'));
            if ($end && $start && $end < $start) {
                $v->errors()->add('target_date', 'Debe ser posterior o igual al inicio.');
            }
            $metric = $this->input('metric_key', $goal?->metric_key);
            if ($metric === 'body_fat_percent') {
                foreach (['start_value', 'target_value'] as $key) {
                    if ($this->input($key, $goal?->$key) > 100) {
                        $v->errors()->add($key, 'El porcentaje no puede superar 100.');
                    }
                }
            }
        }];
    }
}
