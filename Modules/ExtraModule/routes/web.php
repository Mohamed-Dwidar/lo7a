<?php

use Illuminate\Support\Facades\Route;
use Modules\ExtraModule\app\Http\Controllers\Admin\ExtraAdminModuleController;

/**
 *  Admin: paid extras. can:pricing = list + price / active; create and delete are super-admin only
 *  (name / applies_to / delivery_fee: super-admin only too, enforced by ExtraRequest + ExtraService).
 */
Route::prefix('admin/extras')->name('admin.extras.')->middleware(['admin', 'can:pricing'])->controller(ExtraAdminModuleController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('data', 'data')->name('data');
    Route::patch('reorder', 'reorder')->name('reorder');

    Route::middleware('role:super-admin')->group(function () {
        Route::get('create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::delete('{id}', 'destroy')->name('destroy');
    });

    Route::get('{id}/edit', 'edit')->name('edit');
    Route::put('{id}', 'update')->name('update');
    Route::patch('{id}/active', 'active')->name('active');
});
