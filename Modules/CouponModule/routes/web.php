<?php

use Illuminate\Support\Facades\Route;
use Modules\CouponModule\app\Http\Controllers\Admin\CouponAdminModuleController;

/**
 *  Admin: coupons (can:coupons; super-admin passes it through Gate::before)
 */
Route::prefix('admin/coupons')->name('admin.coupons.')->middleware(['admin', 'can:coupons'])->controller(CouponAdminModuleController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('data', 'data')->name('data');
    Route::get('create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('{id}', 'show')->name('show');
    Route::get('{id}/edit', 'edit')->name('edit');
    Route::put('{id}', 'update')->name('update');
    Route::patch('{id}/active', 'active')->name('active');
    Route::delete('{id}', 'destroy')->name('destroy');
});
