<?php

namespace App\Http\Requests;

class SleepLogRequest extends ActivityRequest
{
    public function rules(): array
    {
        return [
            ...$this->commonRules(true),
            'started_at' => $this->instantRules(),
            'ended_at' => $this->instantRules(),
            'quality' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:5'],
        ];
    }

}
