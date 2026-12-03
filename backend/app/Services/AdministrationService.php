<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class AdministrationService
{
    private function authorizeActor(?User $actor): void
    {
        if ($actor) {
            $actor->refresh();
            abort_unless($actor->is_active && $actor->role === 'admin', 403, 'Tus permisos de administración han cambiado.');
        }
    }

    public function updateUser(?User $actor, int $targetId, array $data): User
    {
        return DB::transaction(function () use ($actor, $targetId, $data) {
            // A single stable lock serializes role/status changes and bootstrap,
            // including simultaneous requests against different administrators.
            SiteSetting::whereKey(1)->lockForUpdate()->firstOrFail();
            $this->authorizeActor($actor);
            $target = User::whereKey($targetId)->lockForUpdate()->firstOrFail();
            if (isset($data['expected_version']) && $target->admin_version !== (int) $data['expected_version']) {
                throw new ConflictHttpException('Esta cuenta ha cambiado. Vuelve a cargarla antes de guardar.');
            }
            $role = $data['role'] ?? $target->role;
            $active = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $target->is_active;
            if ($target->role === 'admin' && $target->is_active && ($role !== 'admin' || ! $active)
                && ! User::where('role', 'admin')->where('is_active', true)->where('id', '!=', $target->id)->exists()) {
                throw ValidationException::withMessages(['role' => 'Debe quedar al menos un administrador activo.']);
            }
            $changes = [];
            foreach (['role' => $role, 'is_active' => $active] as $field => $value) {
                if ($target->$field !== $value) {
                    $changes[$field] = ['from' => $target->$field, 'to' => $value];
                }
            }
            if (! $changes) {
                return $target;
            }
            $target->forceFill(['role' => $role, 'is_active' => $active, 'admin_version' => $target->admin_version + 1]);
            if (! $active) {
                $target->setRememberToken(Str::random(60));
                DB::table('sessions')->where('user_id', $target->id)->delete();
            }
            $target->save();
            $this->audit($actor, $target, $actor ? 'user.updated' : 'user.promoted', $changes);

            return $target;
        });
    }

    public function updateSite(User $actor, array $data): SiteSetting
    {
        return DB::transaction(function () use ($actor, $data) {
            $site = SiteSetting::whereKey(1)->lockForUpdate()->firstOrFail();
            $this->authorizeActor($actor);
            if ($site->version !== (int) $data['expected_version']) {
                throw new ConflictHttpException('La configuración ha cambiado. Vuelve a cargarla antes de guardar.');
            }
            if ($site->default_theme !== $data['default_theme']) {
                $before = $site->default_theme;
                $site->update(['default_theme' => $data['default_theme'], 'version' => $site->version + 1]);
                $this->audit($actor, null, 'site.theme_updated', ['default_theme' => ['from' => $before, 'to' => $site->default_theme]]);
            }

            return $site;
        });
    }

    private function audit(?User $actor, ?User $target, string $action, array $changes): void
    {
        AdminAuditLog::create([
            'actor_id' => $actor?->id, 'actor_name' => $actor?->name ?? 'Consola local',
            'target_user_id' => $target?->id, 'target_name' => $target?->name ?? 'Sitio',
            'action' => $action, 'changes' => $changes, 'created_at' => now(),
        ]);
    }
}
