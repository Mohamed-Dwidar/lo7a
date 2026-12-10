<?php

namespace Modules\AdminModule\app\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\AdminModule\app\Http\Requests\AdminAlertsRequest;
use Modules\AdminModule\app\Http\Requests\AdminPasswordRequest;
use Modules\AdminModule\app\Http\Requests\AdminProfileRequest;
use Modules\AdminModule\app\Services\AdminService;

// "My account" of the logged in admin (no permission needed, never takes an id); the forms answer JSON (custom.js)
class AccountAdminModuleController extends Controller
{
    private $adminService;

    public function __construct(AdminService $adminService)
    {
        $this->adminService = $adminService;
    }

    public function show(Request $request)
    {
        return view('adminmodule::admin.account.show', ['user' => $request->user(), 'admin' => $request->user()->userable]);
    }

    public function updateProfile(AdminProfileRequest $request)
    {
        $this->adminService->updateProfile($request->user(), $request->validated());

        // the page again: the header shows the name and the email
        return response()->json(['message' => __('admin_account.profile_saved'), 'redirect' => route('admin.account')]);
    }

    public function updatePassword(AdminPasswordRequest $request)
    {
        $this->adminService->changePassword($request->user(), $request->validated('password'));
        $request->session()->regenerate();

        // the page again: it needs the new session's CSRF token
        return response()->json(['message' => __('admin_account.password_saved'), 'redirect' => route('admin.account')]);
    }

    // order-alerts.js
    public function updateAlerts(AdminAlertsRequest $request)
    {
        $this->adminService->saveAlerts($request->user(), $request->validated());

        return response()->json(['message' => __('admin_account.alerts_saved')]);
    }
}
