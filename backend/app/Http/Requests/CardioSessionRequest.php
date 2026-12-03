<?php

namespace App\Http\Requests;

use App\Domain\Activity;
use Illuminate\Validation\Rule;

class CardioSessionRequest extends ActivityRequest
{
    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            ...$this->commonRules(true),
            'activity_type' => [$required, Rule::in(Activity::CARDIO_TYPES)],
            'started_at' => $this->instantRules(),
            'duration_seconds' => [$required, 'integer', 'min:1', 'max:86400'],
            'distance_km' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:2000', 'decimal:0,3'],
            'average_heart_rate' => ['sometimes', 'nullable', 'integer', 'min:30', 'max:250'],
            'maximum_heart_rate' => ['sometimes', 'nullable', 'integer', 'min:30', 'max:250'],
        ];
    }

}
