<?php

use Illuminate\Support\Facades\Route;
use Modules\ZoneModule\app\Http\Controllers\Admin\ZoneAdminModuleController;

/**
 *  Admin: delivery zones (can:zones)
 */
Route::prefix('admin/zones')->name('admin.zones.')->middleware(['admin', 'can:zones'])->group(function () {
    Route::get('/', [ZoneAdminModuleController::class, 'index'])->name('index');
    Route::get('data', [ZoneAdminModuleController::class, 'data'])->name('data');
    Route::patch('reorder', [ZoneAdminModuleController::class, 'reorder'])->name('reorder');
    Route::get('create', [ZoneAdminModuleController::class, 'create'])->name('create');
    Route::post('/', [ZoneAdminModuleController::class, 'store'])->name('store');
    Route::get('{id}/edit', [ZoneAdminModuleController::class, 'edit'])->name('edit');
    Route::put('{id}', [ZoneAdminModuleController::class, 'update'])->name('update');
    Route::patch('{id}/active', [ZoneAdminModuleController::class, 'active'])->name('active');
    Route::delete('{id}', [ZoneAdminModuleController::class, 'destroy'])->name('destroy');
});
