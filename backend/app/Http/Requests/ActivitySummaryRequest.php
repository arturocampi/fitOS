<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;

class ActivitySummaryRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            'from' => ['required', 'date_format:Y-m-d', 'after_or_equal:1900-01-01'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            if ($validator->errors()->isEmpty() && CarbonImmutable::parse($this->input('from'))->diffInDays(CarbonImmutable::parse($this->input('to'))) > 365) {
                $validator->errors()->add('to', 'El resumen admite hasta 366 días inclusive.');
            }
        }];
    }
}
