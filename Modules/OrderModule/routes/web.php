<?php

use Illuminate\Support\Facades\Route;
use Modules\OrderModule\app\Http\Controllers\Account\OrderAccountModuleController;
use Modules\OrderModule\app\Http\Controllers\Account\OrderUploadAccountModuleController;

/**
 *  Logged in student: his own orders (/account/orders). Phase A = the student side; admin screens come in phase B.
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
