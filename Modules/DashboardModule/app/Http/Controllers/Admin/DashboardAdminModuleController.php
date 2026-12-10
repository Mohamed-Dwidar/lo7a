<?php

namespace Modules\DashboardModule\app\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\DashboardModule\app\Services\DashboardService;

// the admin home (every admin; each section needs its permission)
class DashboardAdminModuleController extends Controller
{
    // ?period= one of DashboardService::PERIODS (anything else = today)
    public function index(Request $request, DashboardService $dashboardService)
    {
        $period = $request->query('period');

        return view('dashboardmodule::admin.index', $dashboardService->data($request->user(), is_string($period) ? $period : null));
    }
}
