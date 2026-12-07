<?php

namespace Modules\StudentModule\app\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\StudentModule\app\Models\Student;
use Symfony\Component\HttpFoundation\Response;

/**
 * 'student': the student area (/account/*). Guests go to the login page, an inactive user is logged out,
 * any other userable type (admin) gets 403.
 */
class EnsureStudent
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user) {
            throw new AuthenticationException('Unauthenticated.', ['web'], route('login'));
        }

        if (!$user->isActive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => __('usermodule::auth.inactive')]);
        }

        abort_unless($user->hasUserableType(Student::class), 403);

        return $next($request);
    }
}
