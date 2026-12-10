<?php

use Illuminate\Support\Facades\Route;
use Modules\DashboardModule\app\Http\Controllers\Admin\DashboardAdminModuleController;

/**
 *  Admin home: open to every admin, its sections follow the permissions (DashboardService)
 */
Route::get('admin', [DashboardAdminModuleController::class, 'index'])->middleware('admin')->name('admin.dashboard');
