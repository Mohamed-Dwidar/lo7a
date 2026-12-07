<?php

namespace Modules\AdminModule\app\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\AdminModule\app\Http\Requests\LoginAdminRequest;
use Modules\AdminModule\app\Models\Admin;
use Modules\UserModule\app\Services\AuthService;

// /admin/login: the same "web" guard as the students, only users whose userable is an Admin get in
class AdminAuthModuleController extends Controller
{
    private $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function loginForm()
    {
        return view('adminmodule::auth.login');
    }

    public function login(LoginAdminRequest $request)
    {
        $error = $this->authService->login($request, $request->only('email', 'password'), $request->boolean('remember'), Admin::class);
        if ($error) {
            return back()->withErrors(['email' => $error])->onlyInput('email');
        }

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        $this->authService->logout($request);

        return redirect()->route('admin.login');
    }
}
