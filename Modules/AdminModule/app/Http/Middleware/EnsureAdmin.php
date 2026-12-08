<?php

namespace Modules\AdminModule\app\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\AdminModule\app\Models\Admin;
use Symfony\Component\HttpFoundation\Response;

/**
 * 'admin': on the whole /admin group (except the login page). Guests go to the admin login,
 * an inactive admin is logged out, any other userable type (student) gets 403.
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user) {
            throw new AuthenticationException('Unauthenticated.', ['web'], route('admin.login'));
        }

        abort_unless($user->hasUserableType(Admin::class), 403);

        if (!$user->isActive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->withErrors(['email' => __('messages.admins.inactive')]);
        }

        return $next($request);
    }
}
