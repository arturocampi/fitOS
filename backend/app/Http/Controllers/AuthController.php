<?php

namespace App\Http\Controllers;

use App\Http\Requests\AuthRequest;
use App\Http\Requests\ProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(AuthRequest $request)
    {
        $user = DB::transaction(function () use ($request) {
            $u = User::create($request->safe()->only(['name', 'email', 'password']));
            $u->profile()->create(['uses_site_theme' => true]);

            return $u;
        });
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function login(AuthRequest $request)
    {
        if (! Auth::guard('web')->attempt([...$request->safe()->only(['email', 'password']), 'is_active' => true], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'Credenciales incorrectas.']);
        }
        $request->session()->regenerate();

        return (new UserResource($request->user()))->response()->setStatusCode(200);
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    public function me(Request $request)
    {
        return (new UserResource($request->user()))->response()->setStatusCode(200);
    }

    public function profile(ProfileRequest $request)
    {
        $data = $request->validated();
        if (array_key_exists('theme', $data)) {
            $data['uses_site_theme'] = false;
        }
        $request->user()->profile()->updateOrCreate(['user_id' => $request->user()->id], $data);

        return (new UserResource($request->user()->refresh()))->response()->setStatusCode(200);
    }

    public function importedMealNames(Request $request)
    {
        $names = $request->user()->nutritionMealSummaries()->select('meal_name')->distinct()->orderBy('meal_name')->pluck('meal_name');

        return ['data' => $names];
    }
}
