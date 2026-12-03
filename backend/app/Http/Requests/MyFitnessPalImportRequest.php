<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MyFitnessPalImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'files' => ['required', 'array', 'list', 'min:1', 'max:3'],
            'files.*' => ['required', 'file', 'max:2048', 'extensions:csv'],
            'weight_unit' => ['sometimes', 'string', Rule::in(['kg', 'lb'])],
            'preview_token' => [$this->routeIs('mfp-import.confirm') ? 'required' : 'sometimes', 'string', 'max:2000'],
            'confirmed' => [$this->routeIs('mfp-import.confirm') ? 'required' : 'sometimes', 'accepted'],
        ];
    }
}
