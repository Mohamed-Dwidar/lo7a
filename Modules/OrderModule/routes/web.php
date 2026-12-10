<?php

use Illuminate\Support\Facades\Route;
use Modules\OrderModule\app\Http\Controllers\Account\OrderAccountModuleController;
use Modules\OrderModule\app\Http\Controllers\Account\OrderUploadAccountModuleController;
use Modules\OrderModule\app\Http\Controllers\Admin\OrderAdminModuleController;
use Modules\OrderModule\app\Http\Controllers\Admin\OrderFileAdminModuleController;

/**
 *  Logged in student: his own orders (/account/orders)
 */
Route::prefix('account/orders')->name('account.orders.')->middleware('student')->group(function () {
    Route::get('/', [OrderAccountModuleController::class, 'index'])->name('index');
    Route::get('create', [OrderAccountModuleController::class, 'create'])->name('create');
    Route::post('/', [OrderAccountModuleController::class, 'store'])->middleware('throttle:20,1')->name('store');
    Route::post('quote', [OrderAccountModuleController::class, 'quote'])->middleware('throttle:180,1')->name('quote');

    Route::post('uploads', [OrderUploadAccountModuleController::class, 'store'])->middleware('throttle:60,1')->name('uploads.store');
    Route::delete('uploads/{uuid}', [OrderUploadAccountModuleController::class, 'destroy'])->name('uploads.destroy');

    Route::get('{id}', [OrderAccountModuleController::class, 'show'])->whereNumber('id')->name('show');
    Route::get('{id}/files/{file}', [OrderAccountModuleController::class, 'download'])->whereNumber(['id', 'file'])->name('files.download');
    Route::post('{id}/cancel', [OrderAccountModuleController::class, 'cancel'])->whereNumber('id')->name('cancel');
});

/**
 *  Admin: every order (can:orders; super-admin passes it through Gate::before)
 */
Route::prefix('admin/orders')->name('admin.orders.')->middleware(['admin', 'can:orders'])->controller(OrderAdminModuleController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('data', 'data')->name('data');
    Route::get('poll', 'poll')->name('poll');   // new-order alerts (order-alerts.js, every 15s)

    Route::whereNumber(['id', 'file'])->group(function () {
        Route::get('{id}', 'show')->name('show');
        Route::get('{id}/zip', 'zip')->name('zip');
        Route::get('{id}/status', 'editStatus')->name('status.edit');
        Route::patch('{id}/status', 'updateStatus')->name('status.update');
        Route::get('{id}/cancel', 'editCancel')->name('cancel.edit');
        Route::patch('{id}/cancel', 'cancel')->name('cancel.update');
        Route::patch('{id}/payment', 'payment')->name('payment');
        Route::get('{id}/refund', 'editRefund')->name('refund.edit');
        Route::patch('{id}/refund', 'updateRefund')->name('refund.update');
        Route::get('{id}/delivery', 'editDelivery')->name('delivery.edit');
        Route::put('{id}/delivery', 'updateDelivery')->name('delivery.update');
        Route::get('{id}/notes', 'editNotes')->name('notes.edit');
        Route::put('{id}/notes', 'updateNotes')->name('notes.update');
        Route::get('{id}/files/{file}', 'download')->name('files.download');
        Route::patch('{id}/files/{file}/printed', 'printed')->name('files.printed');
        Route::get('{id}/files/{file}/pages', 'editPages')->name('files.pages.edit');
        Route::put('{id}/files/{file}/pages', 'updatePages')->name('files.pages.update');
    });
});

/**
 *  Super-admin: remove the files of old closed orders from the disk
 */
Route::prefix('admin/order-files')->name('admin.order_files.')->middleware(['admin', 'role:super-admin'])->controller(OrderFileAdminModuleController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::delete('/', 'destroy')->name('destroy');
});
