<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'body_measurement_id' => $this->body_measurement_id, 'original_name' => $this->original_name,
            'mime_type' => $this->mime_type, 'size_bytes' => $this->size_bytes, 'sha256' => $this->sha256, 'status' => $this->status, 'created_at' => $this->created_at->toISOString()];
    }
}
