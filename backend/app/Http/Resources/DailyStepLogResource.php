<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DailyStepLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'logged_on' => $this->logged_on->format('Y-m-d'), 'steps' => $this->steps, 'source_type' => $this->source_type, 'notes' => $this->notes];
    }
}
