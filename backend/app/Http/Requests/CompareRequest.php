<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompareRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['first_id' => ['required', 'integer', 'min:1'], 'second_id' => ['required', 'integer', 'min:1', 'different:first_id']];
    }
}
