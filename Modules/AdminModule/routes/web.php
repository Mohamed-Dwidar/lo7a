<?php

use Illuminate\Support\Facades\Route;
use Modules\AdminModule\app\Http\Controllers\Admin\AccountAdminModuleController;
use Modules\AdminModule\app\Http\Controllers\Admin\AdminAdminModuleController;
use Modules\AdminModule\app\Http\Controllers\Admin\RoleAdminModuleController;
use Modules\AdminModule\app\Http\Controllers\Auth\AdminAuthModuleController;

/**
 *  Admin login (guests only)
 */
Route::prefix('admin')->name('admin.')->middleware('guest')->group(function () {
    Route::get('login', [AdminAuthModuleController::class, 'loginForm'])->name('login');
    Route::post('login', [AdminAuthModuleController::class, 'login'])->name('login.store')->middleware('throttle:10,1');
});

/**
 *  Admin area: every other /admin route is behind 'admin' (userable_type admin + active)
 */
Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
    // admin.dashboard (/admin) is in DashboardModule
    Route::post('logout', [AdminAuthModuleController::class, 'logout'])->name('logout');

    // My account: every admin, always the logged in one
    Route::prefix('account')->group(function () {
        Route::get('/', [AccountAdminModuleController::class, 'show'])->name('account');
        Route::put('profile', [AccountAdminModuleController::class, 'updateProfile'])->name('account.profile')->middleware('throttle:10,1');
        Route::put('password', [AccountAdminModuleController::class, 'updatePassword'])->name('account.password')->middleware('throttle:10,1');
        Route::patch('alerts', [AccountAdminModuleController::class, 'updateAlerts'])->name('account.alerts')->middleware('can:orders');
    });

    // super-admin only
    Route::middleware('role:super-admin')->group(function () {
        Route::prefix('admins')->name('admins.')->group(function () {
            Route::get('/', [AdminAdminModuleController::class, 'index'])->name('index');
            Route::get('data', [AdminAdminModuleController::class, 'data'])->name('data');
            Route::get('create', [AdminAdminModuleController::class, 'create'])->name('create');
            Route::post('/', [AdminAdminModuleController::class, 'store'])->name('store');
            Route::get('{id}/edit', [AdminAdminModuleController::class, 'edit'])->name('edit');
            Route::put('{id}', [AdminAdminModuleController::class, 'update'])->name('update');
            Route::delete('{id}', [AdminAdminModuleController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('roles')->name('roles.')->group(function () {
            Route::get('/', [RoleAdminModuleController::class, 'index'])->name('index');
            Route::get('data', [RoleAdminModuleController::class, 'data'])->name('data');
            Route::get('create', [RoleAdminModuleController::class, 'create'])->name('create');
            Route::post('/', [RoleAdminModuleController::class, 'store'])->name('store');
            Route::get('{id}/edit', [RoleAdminModuleController::class, 'edit'])->name('edit');
            Route::put('{id}', [RoleAdminModuleController::class, 'update'])->name('update');
            Route::delete('{id}', [RoleAdminModuleController::class, 'destroy'])->name('destroy');
        });
    });
});
