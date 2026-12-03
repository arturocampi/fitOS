<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\BodyMeasurement;
use App\Models\User;
use App\Services\AdministrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role = 'user'): User
    {
        $user = User::factory()->create(['role' => $role]);
        $user->profile()->create([]);

        return $user->refresh();
    }

    public function test_registration_cannot_assign_privileges_and_public_settings_are_minimal(): void
    {
        $this->getJson('/api/v1/site')->assertExactJson(['data' => ['default_theme' => 'dark']]);
        $payload = ['name' => 'Cuenta', 'email' => 'new@example.test', 'password' => 'Password12345', 'password_confirmation' => 'Password12345'];
        $this->postJson('/api/v1/register', [...$payload, 'role' => 'admin', 'is_active' => true])
            ->assertUnprocessable()->assertJsonValidationErrors(['role', 'is_active']);
        $this->postJson('/api/v1/register', $payload)->assertCreated()
            ->assertJsonPath('data.role', 'user')->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.profile.uses_site_theme', true);
        $this->patchJson('/api/v1/me/profile', ['role' => 'admin', 'uses_site_theme' => true])
            ->assertUnprocessable()->assertJsonValidationErrors(['role', 'uses_site_theme']);
        $this->assertDatabaseHas('users', ['email' => 'new@example.test', 'role' => 'user']);
    }

    public function test_administration_requires_an_active_administrator(): void
    {
        foreach (['summary', 'users', 'settings', 'audit'] as $path) {
            $this->getJson('/api/v1/admin/'.$path)->assertUnauthorized();
        }
        $normal = $this->account();
        $this->actingAs($normal);
        foreach (['summary', 'users', 'settings', 'audit'] as $path) {
            $this->getJson('/api/v1/admin/'.$path)->assertForbidden();
        }
        $this->patchJson('/api/v1/admin/users/999999', ['role' => 'admin', 'expected_version' => 0])->assertForbidden();
        $this->patchJson('/api/v1/admin/settings', ['default_theme' => 'light', 'expected_version' => 0])->assertForbidden();
    }

    public function test_user_listing_is_paginated_filtered_and_excludes_health_and_credentials(): void
    {
        $admin = $this->account('admin');
        $owner = $this->account();
        $owner->forceFill(['name' => 'Buscable'])->save();
        $measurement = BodyMeasurement::factory()->create(['user_id' => $owner->id]);
        $this->actingAs($admin)->getJson('/api/v1/admin/users?per_page=1&search=BUSCABLE&role=user&status=active')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $owner->id)->assertJsonMissingPath('data.0.profile')
            ->assertJsonMissingPath('data.0.password')->assertJsonMissingPath('data.0.remember_token');
        $this->getJson('/api/v1/admin/users?per_page=101')->assertUnprocessable();
        $this->getJson('/api/v1/admin/users?role=owner')->assertUnprocessable();
        $this->getJson('/api/v1/admin/summary')->assertOk()->assertJsonPath('data.users', 2)->assertJsonPath('data.active_admins', 1);
        // Administrative permissions never bypass the existing owner policies.
        $this->getJson('/api/v1/measurements/'.$measurement->id)->assertForbidden();
    }

    public function test_permission_changes_are_versioned_and_audited_without_changing_other_user_fields(): void
    {
        $admin = $this->account('admin');
        $target = $this->account();
        $password = $target->password;
        $this->actingAs($admin)->patchJson('/api/v1/admin/users/'.$target->id, ['role' => 'admin', 'expected_version' => 0])
            ->assertOk()->assertJsonPath('data.role', 'admin')->assertJsonPath('data.admin_version', 1);
        $this->assertSame($password, $target->fresh()->password);
        $this->assertSame($target->email, $target->fresh()->email);
        $this->getJson('/api/v1/admin/audit?action=user.updated')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.actor_id', $admin->id)->assertJsonPath('data.0.target_user_id', $target->id)
            ->assertJsonPath('data.0.changes.role.from', 'user')->assertJsonPath('data.0.changes.role.to', 'admin');
        $this->patchJson('/api/v1/admin/users/'.$target->id, ['is_active' => false, 'expected_version' => 0])->assertConflict();
        $this->assertTrue($target->fresh()->is_active);
        $this->assertDatabaseCount('admin_audit_logs', 1);
        $this->patchJson('/api/v1/admin/users/'.$target->id, ['password' => 'Changed12345', 'role' => 'user', 'expected_version' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_the_last_active_administrator_cannot_be_demoted_or_disabled(): void
    {
        $admin = $this->account('admin');
        $inactive = $this->account('admin');
        $inactive->forceFill(['is_active' => false])->save();
        $this->actingAs($admin);
        foreach ([['role' => 'user'], ['is_active' => false], ['role' => 'user', 'is_active' => false]] as $change) {
            $this->patchJson('/api/v1/admin/users/'.$admin->id, [...$change, 'expected_version' => 0])
                ->assertUnprocessable()->assertJsonValidationErrors('role');
        }
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin', 'is_active' => true]);
        $this->assertDatabaseCount('admin_audit_logs', 0);
    }

    public function test_self_demotion_is_allowed_with_another_admin_and_revokes_administrative_access(): void
    {
        $admin = $this->account('admin');
        $this->account('admin');
        $this->actingAs($admin)->patchJson('/api/v1/admin/users/'.$admin->id, ['role' => 'user', 'expected_version' => 0])->assertOk();
        $this->getJson('/api/v1/admin/users')->assertForbidden();
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.role', 'user');
    }

    public function test_deactivation_revokes_sessions_and_remember_tokens_and_preserves_records(): void
    {
        $admin = $this->account('admin');
        $target = $this->account();
        $target->forceFill(['remember_token' => 'old-recaller'])->save();
        $measurement = BodyMeasurement::factory()->create(['user_id' => $target->id]);
        DB::table('sessions')->insert(['id' => Str::random(40), 'user_id' => $target->id, 'payload' => '', 'last_activity' => time()]);
        $this->actingAs($admin)->patchJson('/api/v1/admin/users/'.$target->id, ['is_active' => false, 'expected_version' => 0])
            ->assertOk()->assertJsonPath('data.is_active', false);
        $this->assertDatabaseMissing('sessions', ['user_id' => $target->id]);
        $this->assertNotSame('old-recaller', $target->fresh()->remember_token);
        $this->assertDatabaseHas('body_measurements', ['id' => $measurement->id, 'user_id' => $target->id]);
        $this->actingAs($target)->getJson('/api/v1/me')->assertUnauthorized();
        // Each real HTTP request has fresh guards; actingAs caches them between test requests.
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/login', ['email' => $target->email, 'password' => 'password'])->assertUnprocessable();
        $this->actingAs($admin)->patchJson('/api/v1/admin/users/'.$target->id, ['is_active' => true, 'expected_version' => 1])->assertOk();
        $this->actingAs($target)->getJson('/api/v1/measurements/'.$measurement->id)->assertOk();
    }

    public function test_self_deactivation_logs_out_the_actor_when_another_admin_remains(): void
    {
        $admin = $this->account('admin');
        $this->account('admin');
        $this->actingAs($admin)->patchJson('/api/v1/admin/users/'.$admin->id, ['is_active' => false, 'expected_version' => 0])
            ->assertOk()->assertJsonPath('data.is_active', false);
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->assertDatabaseCount('admin_audit_logs', 1);
        $this->assertSame(1, User::where('role', 'admin')->where('is_active', true)->count());
    }

    public function test_site_changes_are_validated_audited_and_preserve_personal_theme_choices(): void
    {
        $admin = $this->account('admin');
        $personal = $this->account();
        $following = $this->account();
        $following->profile->update(['uses_site_theme' => true]);
        $this->actingAs($admin)->patchJson('/api/v1/admin/settings', ['default_theme' => 'light', 'expected_version' => 0])
            ->assertOk()->assertJsonPath('data.default_theme', 'light')->assertJsonPath('data.version', 1);
        $this->getJson('/api/v1/site')->assertExactJson(['data' => ['default_theme' => 'light']]);
        $this->patchJson('/api/v1/admin/settings', ['default_theme' => 'dark', 'expected_version' => 0])->assertConflict();
        $this->patchJson('/api/v1/admin/settings', ['default_theme' => 'sand', 'expected_version' => 1])->assertUnprocessable();
        $this->getJson('/api/v1/admin/audit?action=site.theme_updated')->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.changes.default_theme.from', 'dark')->assertJsonPath('data.0.changes.default_theme.to', 'light');
        $this->actingAs($personal)->getJson('/api/v1/me')->assertJsonPath('data.profile.theme', 'dark');
        $this->actingAs($following)->getJson('/api/v1/me')->assertJsonPath('data.profile.theme', 'light');
        $this->patchJson('/api/v1/me/profile', ['theme' => 'dark'])->assertOk()->assertJsonPath('data.profile.uses_site_theme', false);
        $this->getJson('/api/v1/me')->assertJsonPath('data.profile.theme', 'dark');
    }

    public function test_console_bootstrap_is_explicit_and_audited(): void
    {
        $user = $this->account();
        $this->artisan('fitos:make-admin', ['email' => 'missing@example.test'])->assertFailed();
        $this->artisan('fitos:make-admin', ['email' => strtoupper($user->email)])->assertSuccessful();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'admin']);
        $this->assertDatabaseHas('admin_audit_logs', ['actor_id' => null, 'actor_name' => 'Consola local', 'action' => 'user.promoted', 'target_user_id' => $user->id]);
        $this->artisan('fitos:make-admin', ['email' => $user->email])->assertSuccessful();
        $this->assertDatabaseCount('admin_audit_logs', 1);
    }

    public function test_a_revoked_actor_cannot_use_a_previously_loaded_admin_model(): void
    {
        $admin = $this->account('admin');
        $other = $this->account('admin');
        $target = $this->account();
        $service = app(AdministrationService::class);
        $service->updateUser($other, $admin->id, ['role' => 'user', 'expected_version' => 0]);
        try {
            $service->updateUser($admin, $target->id, ['role' => 'admin', 'expected_version' => 0]);
            $this->fail('Los permisos revocados deben comprobarse después del bloqueo.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
        $this->assertDatabaseHas('users', ['id' => $target->id, 'role' => 'user']);
    }

    public function test_failed_audit_write_rolls_back_account_changes(): void
    {
        $admin = $this->account('admin');
        $target = $this->account();
        AdminAuditLog::creating(function () {
            throw new \RuntimeException('Simulated audit failure');
        });
        try {
            app(AdministrationService::class)->updateUser($admin, $target->id, ['role' => 'admin', 'expected_version' => 0]);
            $this->fail('La transacción debe fallar si no puede registrar la acción.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulated audit failure', $exception->getMessage());
        } finally {
            AdminAuditLog::flushEventListeners();
        }
        $this->assertDatabaseHas('users', ['id' => $target->id, 'role' => 'user', 'admin_version' => 0]);
        $this->assertDatabaseCount('admin_audit_logs', 0);
    }
}
