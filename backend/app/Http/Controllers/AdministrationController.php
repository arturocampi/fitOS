<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdminListRequest;
use App\Http\Requests\AdminUserRequest;
use App\Models\AdminAuditLog;
use App\Models\MeasurementDocument;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\AdministrationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AdministrationController extends Controller
{
    public function summary()
    {
        return ['data' => [
            'users' => User::count(), 'active_users' => User::where('is_active', true)->count(),
            'active_admins' => User::where('role', 'admin')->where('is_active', true)->count(),
            'documents' => MeasurementDocument::count(), 'storage_bytes' => (int) MeasurementDocument::sum('size_bytes'),
        ]];
    }

    public function users(AdminListRequest $request)
    {
        $query = User::query()->select(['id', 'name', 'email', 'role', 'is_active', 'admin_version', 'created_at']);
        if ($search = trim((string) $request->input('search', ''))) {
            // Lowercasing is portable between SQLite and PostgreSQL.
            $term = '%'.mb_strtolower($search).'%';
            $query->where(fn ($q) => $q->whereRaw('LOWER(name) LIKE ?', [$term])->orWhereRaw('LOWER(email) LIKE ?', [$term]));
        }
        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }
        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        return JsonResource::collection($query->orderByDesc('id')->paginate($request->integer('per_page', 20))->withQueryString());
    }

    public function updateUser(AdminUserRequest $request, int $user, AdministrationService $service)
    {
        $updated = $service->updateUser($request->user(), $user, $request->validated());
        if ($updated->id === $request->user()->id && ! $updated->is_active) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
        }

        return ['data' => $updated->only(['id', 'name', 'email', 'role', 'is_active', 'admin_version', 'created_at'])];
    }

    public function settings()
    {
        return ['data' => SiteSetting::current()->only(['default_theme', 'version'])];
    }

    public function updateSettings(Request $request, AdministrationService $service)
    {
        $data = $request->validate([
            'default_theme' => ['required', Rule::in(['dark', 'light'])],
            'expected_version' => ['required', 'integer', 'min:0'],
        ]);

        return ['data' => $service->updateSite($request->user(), $data)->only(['default_theme', 'version'])];
    }

    public function audit(AdminListRequest $request)
    {
        $query = AdminAuditLog::query();
        if ($request->filled('action')) {
            $query->where('action', $request->input('action'));
        }

        return JsonResource::collection($query->orderByDesc('id')->paginate($request->integer('per_page', 20))->withQueryString());
    }
}
