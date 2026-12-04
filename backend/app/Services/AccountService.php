<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\Recaller;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountService
{
    private function lockedAccount(User $actor): User
    {
        $user = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
        abort_unless($user->is_active, 401, 'Esta cuenta está desactivada.');

        return $user;
    }

    private function confirmPassword(User $user, array $data): void
    {
        if (! Hash::check($data['current_password'] ?? '', $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'La contraseña actual no es correcta.']);
        }
    }

    public function updateAccount(User $actor, array $data): User
    {
        try {
            return DB::transaction(function () use ($actor, $data) {
                $user = $this->lockedAccount($actor);
                if (isset($data['email']) && $data['email'] !== $user->email) {
                    $this->confirmPassword($user, $data);
                    if (User::whereRaw('LOWER(email) = ?', [$data['email']])->whereKeyNot($user->id)->exists()) {
                        throw ValidationException::withMessages(['email' => 'Este correo ya está en uso.']);
                    }
                    DB::table('password_reset_tokens')->whereIn('email', [$user->email, $data['email']])->delete();
                    $user->email = $data['email'];
                    $user->email_verified_at = null;
                }
                if (isset($data['name'])) {
                    $user->name = $data['name'];
                }
                $user->save();

                return $user;
            });
        } catch (UniqueConstraintViolationException $exception) {
            // Catch outside the transaction so PostgreSQL has rolled it back.
            throw ValidationException::withMessages(['email' => 'Este correo ya está en uso.']);
        }
    }

    public function changePassword(User $actor, array $data, ?string $rememberCookie): array
    {
        return DB::transaction(function () use ($actor, $data, $rememberCookie) {
            $user = $this->lockedAccount($actor);
            $this->confirmPassword($user, $data);
            $remember = false;
            if ($rememberCookie) {
                $recaller = new Recaller($rememberCookie);
                $remember = $recaller->valid()
                    && (string) $recaller->id() === (string) $user->id
                    && hash_equals($user->getRememberToken() ?? '', $recaller->token())
                    && hash_equals(Auth::guard('web')->hashPasswordForCookie($user->password), $recaller->hash());
            }
            $user->password = $data['password'];
            $user->setRememberToken(Str::random(60));
            $user->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();

            return [$user, $remember];
        });
    }
}
