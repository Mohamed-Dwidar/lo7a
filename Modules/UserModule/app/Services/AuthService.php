<?php

namespace Modules\UserModule\app\Services;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Login / logout / password reset on the single "web" guard, for every userable type.
 * The area decides which userable class may log in: the students login accepts Student only, the admin login Admin only.
 */
class AuthService
{
    /**
     * null = logged in; else the error message (the user is logged out again).
     */
    public function login(Request $request, array $credentials, bool $remember, string $userableType): ?string
    {
        if (!Auth::guard('web')->attempt($credentials, $remember)) {
            return __('auth.failed');
        }

        $user = Auth::guard('web')->user();
        $error = null;
        if ($user->userable_type !== $userableType || !$user->userable) {
            $error = __('auth.failed');
        } elseif (!$user->isActive()) {
            $error = __('usermodule::auth.inactive');
        }

        if ($error) {
            Auth::guard('web')->logout();
            return $error;
        }

        $request->session()->regenerate();
        return null;
    }

    public function loginUser($user, Request $request): void
    {
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
    }

    public function logout(Request $request): void
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    // the reset link, sent only when the email belongs to a $userableType login; the broker status (Password::RESET_LINK_SENT ...)
    public function sendResetLink(string $email, string $userableType): string
    {
        return Password::broker()->sendResetLink(['email' => $email], function ($user, $token) use ($userableType) {
            if ($user->hasUserableType($userableType)) {
                $user->sendPasswordResetNotification($token);
            }
        });
    }

    // the broker status (Password::PASSWORD_RESET ...)
    public function resetPassword(array $data): string
    {
        return Password::broker()->reset($data, function ($user, $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });
    }
}
