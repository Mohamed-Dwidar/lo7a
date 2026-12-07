<?php

use Illuminate\Support\Facades\Route;
use Modules\StudentModule\app\Http\Controllers\Account\StudentAccountModuleController;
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
});
