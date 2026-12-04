<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['name', 'email'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => $field === 'email' ? mb_strtolower(trim($this->input($field))) : trim($this->input($field))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required_without:email', 'string', 'max:100'],
            'email' => ['required_without:name', 'string', 'email', 'max:254'],
            'current_password' => ['sometimes', 'required', 'string', 'max:72', function ($attribute, $value, $fail) {
                if (is_string($value) && strlen($value) > 72) {
                    $fail('La contraseña no puede superar 72 bytes.');
                }
            }],
            'id' => ['prohibited'], 'user_id' => ['prohibited'], 'owner_id' => ['prohibited'],
            'role' => ['prohibited'], 'is_active' => ['prohibited'], 'admin_version' => ['prohibited'],
            'password' => ['prohibited'], 'remember_token' => ['prohibited'], 'email_verified_at' => ['prohibited'],
        ];
    }
}
