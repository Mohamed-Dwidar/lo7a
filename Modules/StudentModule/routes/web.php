<?php

use Illuminate\Support\Facades\Route;
use Modules\StudentModule\app\Http\Controllers\Account\AddressAccountModuleController;
use Modules\StudentModule\app\Http\Controllers\Account\PasswordAccountModuleController;
use Modules\StudentModule\app\Http\Controllers\Account\StudentAccountModuleController;
use Modules\StudentModule\app\Http\Controllers\Admin\StudentAdminModuleController;
use Modules\StudentModule\app\Http\Controllers\Auth\StudentAuthModuleController;

/**
 *  Students: register / login / password reset (guests only)
 */
Route::middleware('guest')->group(function () {
    Route::get('login', [StudentAuthModuleController::class, 'loginForm'])->name('login');
    Route::post('login', [StudentAuthModuleController::class, 'login'])->name('login.store')->middleware('throttle:10,1');
    Route::get('register', [StudentAuthModuleController::class, 'registerForm'])->name('register');
    Route::post('register', [StudentAuthModuleController::class, 'register'])->name('register.store')->middleware('throttle:10,1');
    Route::get('forgot-password', [StudentAuthModuleController::class, 'forgotForm'])->name('password.request');
    Route::post('forgot-password', [StudentAuthModuleController::class, 'sendResetLink'])->name('password.email')->middleware('throttle:5,1');
    Route::get('reset-password/{token}', [StudentAuthModuleController::class, 'resetForm'])->name('password.reset');
    Route::post('reset-password', [StudentAuthModuleController::class, 'reset'])->name('password.update');
});

/**
 *  Logged in student: /account/*
 */
Route::prefix('account')->name('account.')->middleware('student')->group(function () {
    Route::get('/', [StudentAccountModuleController::class, 'dashboard'])->name('dashboard');
    Route::post('logout', [StudentAuthModuleController::class, 'logout'])->name('logout');

    Route::get('profile', [StudentAccountModuleController::class, 'show'])->name('profile.show');
    Route::get('profile/edit', [StudentAccountModuleController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [StudentAccountModuleController::class, 'update'])->name('profile.update');

    Route::get('password', [PasswordAccountModuleController::class, 'edit'])->name('password.edit');
    Route::put('password', [PasswordAccountModuleController::class, 'update'])->name('password.update');

    Route::get('address', [AddressAccountModuleController::class, 'edit'])->name('address.edit');
    Route::put('address', [AddressAccountModuleController::class, 'update'])->name('address.update');
});

/**
 *  Admin: students (can:students; super-admin passes it through Gate::before)
 */
Route::prefix('admin/students')->name('admin.students.')->middleware(['admin', 'can:students'])->controller(StudentAdminModuleController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('data', 'data')->name('data');
    Route::get('create', 'create')->name('create');
    Route::post('/', 'store')->name('store');

    Route::whereNumber('id')->group(function () {
        Route::get('{id}', 'show')->name('show');
        Route::get('{id}/edit', 'edit')->name('edit');
        Route::put('{id}', 'update')->name('update');
        Route::patch('{id}/active', 'active')->name('active');
        Route::post('{id}/password-link', 'passwordLink')->name('password_link');
        Route::delete('{id}', 'destroy')->name('destroy');
    });
});
