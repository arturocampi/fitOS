<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class DailyStepLogRequest extends ActivityRequest
{
    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';
        $today = now($this->user()->profile?->timezone ?? 'Europe/Madrid')->format('Y-m-d');

        return [
            ...$this->commonRules(),
            'logged_on' => [$required, 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:'.$today,
                Rule::unique('daily_step_logs')->where('user_id', $this->user()->id)->ignore($this->record()?->id)],
            'steps' => [$required, 'integer', 'min:0', 'max:200000'],
        ];
    }
}
