<?php

namespace Modules\UserModule\app\Services;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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

        return $this->afterLogin($request, $userableType);
    }

    /**
     * Login with a user the caller found itself (students: by mobile number, StudentService::findUserByPhone).
     * null = logged in; else the error message. A missing user costs the same hash check (no timing hint).
     */
    public function loginFound(Request $request, $user, string $password, bool $remember, string $userableType): ?string
    {
        if (!$user) {
            Hash::check($password, '$2y$12$' . str_repeat('a', 53));
            return __('auth.failed');
        }
        if (!Auth::guard('web')->getProvider()->validateCredentials($user, ['password' => $password])) {
            return __('auth.failed');
        }

        Auth::guard('web')->login($user, $remember);
        return $this->afterLogin($request, $userableType);
    }

    // the logged in user must be of $userableType and active, else he is logged out again
    private function afterLogin(Request $request, string $userableType): ?string
    {
        $user = Auth::guard('web')->user();
        $error = null;
        if ($user->userable_type !== $userableType || !$user->userable) {
            $error = __('auth.failed');
        } elseif (!$user->isActive()) {
            $error = __('messages.auth.inactive');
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

    /**
     * The reset link, sent only when the email belongs to a $userableType login whose userable exists (not soft deleted);
     * the broker status (Password::RESET_LINK_SENT ...). $notification: token => the email to send, default the reset email.
     */
    public function sendResetLink(string $email, string $userableType, ?callable $notification = null): string
    {
        return Password::broker()->sendResetLink(['email' => $email], function ($user, $token) use ($userableType, $notification) {
            if ($user->hasUserableType($userableType) && $user->userable) {
                $notification ? $user->notify($notification($token)) : $user->sendPasswordResetNotification($token);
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
