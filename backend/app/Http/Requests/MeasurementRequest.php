<?php

namespace App\Http\Requests;

use App\Domain\Metrics;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MeasurementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! $this->route('measurement') || $this->user()->can('update', $this->route('measurement'));
    }

    public function rules(): array
    {
        $record = $this->route('measurement');
        $csv = $record?->source_type === 'myfitnesspal_csv';
        $creating = $this->isMethod('POST');
        $today = now($this->user()->profile?->timezone ?? 'Europe/Madrid')->format('Y-m-d');

        return [
            'measured_at' => $csv ? ['prohibited'] : [...($creating ? ['required_without:measured_on'] : ['sometimes']), 'prohibits:measured_on', 'date', 'after_or_equal:1900-01-01', 'before_or_equal:now', 'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/'],
            'measured_on' => [...($creating ? ['required_without:measured_at'] : ['sometimes']), 'prohibits:measured_at', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:'.$today, ...($csv ? [Rule::in([$record->measured_on?->format('Y-m-d')])] : [])],
            'source_type' => ['sometimes', Rule::in($csv ? ['myfitnesspal_csv'] : ['manual', 'inbody', 'scale', 'report'])],
            'notes' => ['nullable', 'string', 'max:5000'], ...Metrics::rules(),
        ];
    }

    public function after(): array
    {
        return [function ($v) {
            $record = $this->route('measurement');
            $values = array_replace($record?->only(array_keys(Metrics::UNITS)) ?? [], $this->only(array_keys(Metrics::UNITS)));
            if (! collect($values)->contains(fn ($value) => $value !== null && $value !== '')) {
                $v->errors()->add('weight_kg', 'Introduce al menos una métrica.');
            }
        }];
    }
}
