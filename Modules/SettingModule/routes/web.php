<?php

use Illuminate\Support\Facades\Route;
use Modules\SettingModule\app\Http\Controllers\Admin\SettingAdminModuleController;

/**
 *  Admin: site settings (super-admin only)
 */
Route::prefix('admin/settings')->name('admin.settings.')->middleware(['admin', 'role:super-admin'])->group(function () {
    Route::get('/', [SettingAdminModuleController::class, 'edit'])->name('edit');
    Route::put('/', [SettingAdminModuleController::class, 'update'])->name('update');
});
