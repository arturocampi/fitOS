<?php

namespace App\Services;

use App\Models\MeasurementDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DocumentService
{
    public function upload(User $user, UploadedFile $file, ?int $measurementId): MeasurementDocument
    {
        return DB::transaction(function () use ($user, $file, $measurementId) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($user->documents()->sum('size_bytes') + $file->getSize() > config('fitos.storage_quota_mb') * 1024 * 1024) {
                throw ValidationException::withMessages(['file' => 'Has alcanzado el límite de almacenamiento.']);
            }
            $path = $file->store('documents/'.$user->id, 'private');
            try {
                return $user->documents()->create(['body_measurement_id' => $measurementId, 'original_name' => mb_substr(preg_replace('~[\x00-\x1f\x7f]~u', '_', str_replace(['/', chr(92)], '_', $file->getClientOriginalName())), 0, 200),
                    'storage_path' => $path, 'mime_type' => $file->getMimeType(), 'size_bytes' => $file->getSize(), 'sha256' => hash_file('sha256', $file->getRealPath()), 'status' => 'review_required']);
            } catch (\Throwable $e) {
                Storage::disk('private')->delete($path);
                throw $e;
            }
        });
    }

    public function delete(MeasurementDocument $document): void
    {
        Storage::disk('private')->delete($document->storage_path);
        $document->delete();
    }
}
