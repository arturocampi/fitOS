<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! $this->route('document') || $this->user()->can('update', $this->route('document'));
    }

    public function rules(): array
    {
        return ['file' => [$this->isMethod('POST') ? 'required' : 'prohibited', 'file', 'mimes:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png', 'extensions:pdf,jpg,jpeg,png', 'max:'.config('fitos.upload_max_kb')],
            'body_measurement_id' => ['nullable', 'integer', Rule::exists('body_measurements', 'id')->where('user_id', $this->user()->id)],
            'status' => [$this->isMethod('POST') ? 'prohibited' : 'sometimes', Rule::in(['review_required', 'completed'])],
            'review_confirmed' => ['sometimes', 'accepted']];
    }

    public function after(): array
    {
        return [function ($v) {
            if ($this->input('status') === 'completed') {
                if (! $this->boolean('review_confirmed')) {
                    $v->errors()->add('review_confirmed', 'Confirma la revisión manual.');
                }
                if (! $this->input('body_measurement_id', $this->route('document')?->body_measurement_id)) {
                    $v->errors()->add('body_measurement_id', 'Vincula una medición antes de completar la revisión.');
                }
            }
        }];
    }
}
