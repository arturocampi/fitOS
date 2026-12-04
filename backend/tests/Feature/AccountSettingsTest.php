<?php

namespace Tests\Feature;

use App\Models\BodyMeasurement;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function account(array $attributes = []): User
    {
        $user = User::factory()->create(['password' => 'Password12345', ...$attributes]);
        $user->profile()->create(['height_cm' => 180, 'theme' => 'light']);

        return $user;
    }

    private function passwordPayload(array $extra = []): array
    {
        return ['current_password' => 'Password12345', 'password' => 'NewPassword67890', 'password_confirmation' => 'NewPassword67890', ...$extra];
    }

    public function test_name_only_update_preserves_credentials_privileges_profile_and_records(): void
    {
        $user = $this->account(['role' => 'admin']);
        $measurement = BodyMeasurement::factory()->create(['user_id' => $user->id]);
        $password = $user->password;
        $remember = $user->remember_token;
        $this->actingAs($user)->patchJson('/api/v1/me/account', ['name' => '  Nuevo nombre  '])
            ->assertOk()->assertJsonPath('data.name', 'Nuevo nombre')->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.role', 'admin')->assertJsonPath('data.profile.height_cm', 180)
            ->assertJsonPath('data.profile.theme', 'light')->assertJsonMissingPath('data.password')->assertJsonMissingPath('data.remember_token');
        $this->assertSame($password, $user->fresh()->password);
        $this->assertSame($remember, $user->fresh()->remember_token);
        $this->assertDatabaseHas('body_measurements', ['id' => $measurement->id, 'user_id' => $user->id]);
    }

    public function test_email_change_requires_current_password_and_is_atomic(): void
    {
        $user = $this->account();
        $this->actingAs($user);
        foreach ([[], ['current_password' => 'wrong']] as $extra) {
            $this->patchJson('/api/v1/me/account', ['name' => 'No guardar', 'email' => 'changed@example.test', ...$extra])
                ->assertUnprocessable()->assertJsonValidationErrors('current_password');
            $this->assertSame($user->email, $user->fresh()->email);
            $this->assertSame($user->name, $user->fresh()->name);
        }
        $this->patchJson('/api/v1/me/account', ['name' => 'Nombre sin contraseña', 'email' => '  '.strtoupper($user->email).'  '])
            ->assertOk()->assertJsonPath('data.email', $user->email);
    }

    public function test_email_change_normalizes_email_clears_verification_and_old_recovery_tokens_and_allows_login(): void
    {
        $user = $this->account(['email' => 'before@example.test', 'email_verified_at' => now()]);
        DB::table('password_reset_tokens')->insert([
            ['email' => $user->email, 'token' => 'old', 'created_at' => now()],
            ['email' => 'after@example.test', 'token' => 'stale', 'created_at' => now()],
            ['email' => 'other@example.test', 'token' => 'other', 'created_at' => now()],
        ]);
        $this->actingAs($user)->patchJson('/api/v1/me/account', ['email' => '  AFTER@EXAMPLE.TEST ', 'current_password' => 'Password12345'])
            ->assertOk()->assertJsonPath('data.email', 'after@example.test');
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertDatabaseCount('password_reset_tokens', 1);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'other@example.test']);
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.id', $user->id);
        $this->postJson('/api/v1/logout')->assertNoContent();
        Auth::forgetGuards();
        $this->postJson('/api/v1/login', ['email' => 'before@example.test', 'password' => 'Password12345'])->assertUnprocessable();
        $this->postJson('/api/v1/login', ['email' => 'after@example.test', 'password' => 'Password12345'])->assertOk()->assertJsonPath('data.id', $user->id);
    }

    public function test_duplicate_email_does_not_change_either_account(): void
    {
        $user = $this->account();
        $other = $this->account(['email' => 'TAKEN@example.test']);
        $this->actingAs($user)->patchJson('/api/v1/me/account', ['name' => 'No guardar', 'email' => 'taken@example.test', 'current_password' => 'Password12345'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertSame($user->email, $user->fresh()->email);
        $this->assertSame($user->name, $user->fresh()->name);
        $this->assertSame('TAKEN@example.test', $other->fresh()->email);
    }

    #[DataProvider('invalidAccountData')]
    public function test_account_validation(array $data, string $field): void
    {
        $this->actingAs($this->account())->patchJson('/api/v1/me/account', $data)
            ->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    public static function invalidAccountData(): array
    {
        return [
            'empty' => [[], 'name'],
            'blank name' => [['name' => '   '], 'name'],
            'long name' => [['name' => str_repeat('a', 101)], 'name'],
            'bad email' => [['email' => 'invalid'], 'email'],
            'privilege injection' => [['name' => 'Nombre', 'role' => 'admin', 'user_id' => 999], 'role'],
        ];
    }

    #[DataProvider('invalidPasswords')]
    public function test_password_validation_preserves_existing_credentials(array $extra, string $field): void
    {
        $user = $this->account();
        $original = $user->password;
        $this->actingAs($user)->patchJson('/api/v1/me/password', $this->passwordPayload($extra))
            ->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertSame($original, $user->fresh()->password);
    }

    public static function invalidPasswords(): array
    {
        return [
            'wrong current' => [['current_password' => 'wrong'], 'current_password'],
            'same as current' => [['password' => 'Password12345', 'password_confirmation' => 'Password12345'], 'password'],
            'mismatch' => [['password_confirmation' => 'Mismatch12345'], 'password'],
            'short' => [['password' => 'Short123', 'password_confirmation' => 'Short123'], 'password'],
            'no letters' => [['password' => '123456789012', 'password_confirmation' => '123456789012'], 'password'],
            'no numbers' => [['password' => 'OnlyLettersHere', 'password_confirmation' => 'OnlyLettersHere'], 'password'],
            'byte limit' => [['password' => str_repeat('é', 36).'1', 'password_confirmation' => str_repeat('é', 36).'1'], 'password'],
            'privilege injection' => [['is_active' => true], 'is_active'],
        ];
    }

    public function test_password_change_keeps_current_authentication_revokes_other_sessions_and_preserves_owned_data(): void
    {
        $user = $this->account(['role' => 'admin', 'remember_token' => 'old-token']);
        $other = $this->account();
        $measurement = BodyMeasurement::factory()->create(['user_id' => $user->id]);
        DB::table('sessions')->insert([
            ['id' => 'owner-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()],
            ['id' => 'other-session', 'user_id' => $other->id, 'payload' => '', 'last_activity' => time()],
        ]);
        DB::table('password_reset_tokens')->insert(['email' => $user->email, 'token' => 'old', 'created_at' => now()]);
        $this->actingAs($user)->patchJson('/api/v1/me/password', $this->passwordPayload())
            ->assertOk()->assertJsonPath('data.role', 'admin')->assertJsonMissingPath('data.password');
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.id', $user->id);
        $this->assertTrue(Hash::check('NewPassword67890', $user->fresh()->password));
        $this->assertFalse(Hash::check('Password12345', $user->fresh()->password));
        $this->assertNotSame('old-token', $user->fresh()->remember_token);
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->assertDatabaseHas('sessions', ['id' => 'other-session']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->assertDatabaseHas('body_measurements', ['id' => $measurement->id, 'user_id' => $user->id]);
        $this->assertSame($user->email, $user->fresh()->email);
    }

    public function test_remember_cookie_is_renewed_only_for_the_current_valid_device(): void
    {
        $user = $this->account(['remember_token' => 'valid-token']);
        $guard = Auth::guard('web');
        $cookie = $user->id.'|valid-token|'.$guard->hashPasswordForCookie($user->password);
        $this->actingAs($user)->withHeader('Origin', 'http://localhost:3000')->withCookie($guard->getRecallerName(), $cookie)
            ->patchJson('/api/v1/me/password', $this->passwordPayload())
            ->assertOk()->assertCookie($guard->getRecallerName());
        $this->assertNotSame('valid-token', $user->fresh()->remember_token);
    }

    public function test_invalid_remember_cookie_is_not_upgraded_to_a_remembered_session(): void
    {
        $user = $this->account(['remember_token' => 'valid-token']);
        [$changed, $remember] = app(AccountService::class)->changePassword($user, $this->passwordPayload(), $user->id.'|old-token|'.Auth::guard('web')->hashPasswordForCookie($user->password));
        $this->assertFalse($remember);
        $this->assertTrue(Hash::check('NewPassword67890', $changed->password));
    }

    public function test_stale_actor_cannot_use_an_old_password_after_a_competing_change(): void
    {
        $user = $this->account();
        $stale = $user->replicate()->setAttribute('id', $user->id);
        app(AccountService::class)->changePassword($user, $this->passwordPayload(), null);
        foreach (['password', 'email'] as $operation) {
            try {
                if ($operation === 'password') {
                    app(AccountService::class)->changePassword($stale, $this->passwordPayload(), null);
                } else {
                    app(AccountService::class)->updateAccount($stale, ['email' => 'stale@example.test', 'current_password' => 'Password12345']);
                }
                $this->fail('Se aceptó una contraseña anterior desde un actor obsoleto.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('current_password', $exception->errors());
            }
        }
        $this->assertSame($user->email, $user->fresh()->email);
        $this->assertTrue(Hash::check('NewPassword67890', $user->fresh()->password));
    }

    public function test_routes_require_authentication_and_an_active_account(): void
    {
        foreach (['account', 'password'] as $path) {
            $this->patchJson('/api/v1/me/'.$path, [])->assertUnauthorized();
        }
        $inactive = $this->account(['is_active' => false]);
        foreach (['account', 'password'] as $path) {
            $this->actingAs($inactive)->patchJson('/api/v1/me/'.$path, [])->assertUnauthorized();
        }
    }

    public function test_account_and_password_share_a_user_rate_limit(): void
    {
        $this->actingAs($this->account());
        for ($i = 0; $i < 3; $i++) {
            $this->patchJson('/api/v1/me/account', ['name' => 'Nombre'])->assertOk();
        }
        for ($i = 0; $i < 2; $i++) {
            $this->patchJson('/api/v1/me/password', $this->passwordPayload(['current_password' => 'wrong']))->assertUnprocessable();
        }
        $this->patchJson('/api/v1/me/account', ['name' => 'Nombre'])->assertTooManyRequests();
        $this->actingAs($this->account())->patchJson('/api/v1/me/account', ['name' => 'Otra cuenta'])->assertOk();
    }
}
