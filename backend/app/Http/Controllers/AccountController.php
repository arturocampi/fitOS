<?php

namespace App\Http\Controllers;

use App\Http\Requests\AccountRequest;
use App\Http\Requests\PasswordChangeRequest;
use App\Http\Resources\UserResource;
use App\Services\AccountService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

class AccountController extends Controller
{
    public function update(AccountRequest $request, AccountService $service): UserResource
    {
        $user = $service->updateAccount($request->user(), $request->validated());
        Auth::guard('web')->setUser($user);

        return new UserResource($user);
    }

    public function password(PasswordChangeRequest $request, AccountService $service): UserResource
    {
        $guard = Auth::guard('web');
        [$user, $remember] = $service->changePassword($request->user(), $request->validated(), $request->cookie($guard->getRecallerName()));
        // Login renews the session ID, CSRF token and Sanctum's password stamp.
        // A fresh recaller is issued only when this device had a valid one.
        $guard->login($user, $remember);
        if (! $remember) {
            Cookie::queue(Cookie::forget($guard->getRecallerName()));
        }

        return new UserResource($user);
    }
}
