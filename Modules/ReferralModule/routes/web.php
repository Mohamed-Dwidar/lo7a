<?php

use Illuminate\Support\Facades\Route;
use Modules\ReferralModule\app\Http\Controllers\Account\ReferralAccountModuleController;
use Modules\ReferralModule\app\Http\Controllers\Admin\ReferralPayoutAdminModuleController;
use Modules\ReferralModule\app\Http\Controllers\Admin\ReferralSettingAdminModuleController;
use Modules\ReferralModule\app\Http\Controllers\Admin\ReferrerAdminModuleController;

/**
 *  Logged in student: his own referrals (/account/referrals)
 */
Route::prefix('account/referrals')->name('account.referrals.')->middleware('student')->group(function () {
    Route::get('/', [ReferralAccountModuleController::class, 'index'])->name('index');
});

/**
 *  Admin: referrers, payouts, referral settings (can:referrals; super-admin passes it through Gate::before)
 */
Route::prefix('admin/referrals')->name('admin.referrals.')->middleware(['admin', 'can:referrals'])->group(function () {
    Route::get('/', [ReferrerAdminModuleController::class, 'index'])->name('index');
    Route::get('data', [ReferrerAdminModuleController::class, 'data'])->name('data');
    Route::get('students/{id}', [ReferrerAdminModuleController::class, 'show'])->name('show');
    Route::get('students/{id}/payout', [ReferrerAdminModuleController::class, 'payoutForm'])->name('payout.create');
    Route::post('students/{id}/payout', [ReferrerAdminModuleController::class, 'payout'])->name('payout.store');

    Route::get('payouts', [ReferralPayoutAdminModuleController::class, 'index'])->name('payouts.index');
    Route::get('payouts/data', [ReferralPayoutAdminModuleController::class, 'data'])->name('payouts.data');

    Route::get('settings', [ReferralSettingAdminModuleController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [ReferralSettingAdminModuleController::class, 'update'])->name('settings.update');
});
