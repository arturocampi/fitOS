<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReorderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $resource = $this->route('day') ?? $this->route('plan') ?? $this->route('meal');

        return $resource && $this->user()->can('update', $resource);
    }

    public function rules(): array
    {
        return ['ids' => ['required', 'array'], 'ids.*' => ['required', 'integer', 'distinct']];
    }
}
