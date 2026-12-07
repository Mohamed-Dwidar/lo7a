<?php

use Illuminate\Support\Facades\Route;
use Modules\AdminModule\app\Http\Controllers\Admin\AdminAdminModuleController;
use Modules\AdminModule\app\Http\Controllers\Admin\DashboardAdminModuleController;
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
    Route::get('/', [DashboardAdminModuleController::class, 'index'])->name('dashboard');
    Route::post('logout', [AdminAuthModuleController::class, 'logout'])->name('logout');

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
