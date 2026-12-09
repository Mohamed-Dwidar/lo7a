<?php

use Illuminate\Support\Facades\Route;
use Modules\PaperModule\app\Http\Controllers\Admin\PaperPriceAdminModuleController;
use Modules\PaperModule\app\Http\Controllers\Admin\PaperSizeAdminModuleController;
use Modules\PaperModule\app\Http\Controllers\Admin\PaperTypeAdminModuleController;

/**
 *  Admin: paper types, paper sizes and the price matrix (can:pricing)
 */
Route::prefix('admin')->name('admin.')->middleware(['admin', 'can:pricing'])->group(function () {
    Route::prefix('paper-types')->name('paper_types.')->controller(PaperTypeAdminModuleController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('data', 'data')->name('data');
        Route::patch('reorder', 'reorder')->name('reorder');
        Route::get('create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('{id}/edit', 'edit')->name('edit');
        Route::put('{id}', 'update')->name('update');
        Route::patch('{id}/active', 'active')->name('active');
        Route::delete('{id}', 'destroy')->name('destroy');
    });

    Route::prefix('paper-sizes')->name('paper_sizes.')->controller(PaperSizeAdminModuleController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('data', 'data')->name('data');
        Route::patch('reorder', 'reorder')->name('reorder');
        Route::get('create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('{id}/edit', 'edit')->name('edit');
        Route::put('{id}', 'update')->name('update');
        Route::patch('{id}/active', 'active')->name('active');
        Route::delete('{id}', 'destroy')->name('destroy');
    });

    Route::get('paper-prices', [PaperPriceAdminModuleController::class, 'edit'])->name('paper_prices.edit');
    Route::put('paper-prices', [PaperPriceAdminModuleController::class, 'update'])->name('paper_prices.update');
});
