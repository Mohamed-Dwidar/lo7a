<?php

namespace Modules\AdminModule\app\Http\Controllers\Admin;

use Illuminate\Routing\Controller;

class DashboardAdminModuleController extends Controller
{
    // placeholder until the first admin screens (orders, students, ...)
    public function index()
    {
        return view('adminmodule::dashboard');
    }
}
