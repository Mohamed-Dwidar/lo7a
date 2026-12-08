<?php

use Illuminate\Support\Facades\Route;
use Modules\PickupPointModule\app\Http\Controllers\Admin\PickupPointAdminModuleController;

/**
 *  Admin: pickup points (can:pickup_points)
 */
Route::prefix('admin/pickup-points')->name('admin.pickup_points.')->middleware(['admin', 'can:pickup_points'])->group(function () {
    Route::get('/', [PickupPointAdminModuleController::class, 'index'])->name('index');
    Route::get('data', [PickupPointAdminModuleController::class, 'data'])->name('data');
    Route::patch('reorder', [PickupPointAdminModuleController::class, 'reorder'])->name('reorder');
    Route::get('create', [PickupPointAdminModuleController::class, 'create'])->name('create');
    Route::post('/', [PickupPointAdminModuleController::class, 'store'])->name('store');
    Route::get('{id}/edit', [PickupPointAdminModuleController::class, 'edit'])->name('edit');
    Route::put('{id}', [PickupPointAdminModuleController::class, 'update'])->name('update');
    Route::patch('{id}/active', [PickupPointAdminModuleController::class, 'active'])->name('active');
    Route::delete('{id}', [PickupPointAdminModuleController::class, 'destroy'])->name('destroy');
});
