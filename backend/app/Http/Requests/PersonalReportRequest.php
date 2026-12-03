<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PersonalReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $today = CarbonImmutable::now($this->user()->profile?->timezone ?? 'Europe/Madrid')->format('Y-m-d');
        $date = ['date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:'.$today];

        return [
            'period' => ['required', Rule::in(['week', 'month', 'custom'])],
            'reference_date' => ['required_unless:period,custom', 'prohibited_if:period,custom', ...$date],
            'from' => ['required_if:period,custom', 'prohibited_unless:period,custom', ...$date],
            'to' => ['required_if:period,custom', 'prohibited_unless:period,custom', ...$date, 'after_or_equal:from'],
            'expected_digest' => [$this->routeIs('reports.pdf') ? 'required' : 'sometimes', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
            'user_id' => ['prohibited'], 'owner_id' => ['prohibited'],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            if ($validator->errors()->isNotEmpty() || $this->input('period') !== 'custom') {
                return;
            }
            if (CarbonImmutable::parse($this->input('from'))->diffInDays(CarbonImmutable::parse($this->input('to'))) >= 92) {
                $validator->errors()->add('to', 'El intervalo personalizado admite un máximo de 92 días, incluidos ambos extremos.');
            }
        }];
    }
}
