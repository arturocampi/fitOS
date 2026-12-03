<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role ?? 'user',
            'is_active' => $this->is_active,
            'profile' => [
                'height_cm' => $this->profile?->height_cm,
                'birth_date' => $this->profile?->birth_date?->format('Y-m-d'),
                'sex_at_birth' => $this->profile?->sex_at_birth,
                'timezone' => $this->profile?->timezone ?? 'Europe/Madrid',
                'unit_system' => $this->profile?->unit_system ?? 'metric',
                'date_format' => $this->profile?->date_format ?? 'DD/MM/YYYY',
                'theme' => $this->profile?->uses_site_theme ? \App\Models\SiteSetting::current()->default_theme : ($this->profile?->theme ?? 'dark'),
                'uses_site_theme' => (bool) $this->profile?->uses_site_theme,
                'imported_meal_names' => (object) ($this->profile?->imported_meal_names ?? []),
            ],
        ];
    }
}
