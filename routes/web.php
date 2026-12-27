<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('landing');
Route::view('/portal', 'auth.portal')->name('portal');
Route::view('/login', 'auth.login')->name('login');
Route::view('/register', 'auth.register')->name('register');

Route::view('/guardian/dashboard', 'guardian.dashboard')->name('guardian.dashboard');
Route::view('/doctor/dashboard', 'doctor.dashboard')->name('doctor.dashboard');

Route::prefix('admin')->name('admin.ui.')->group(function () {
    Route::redirect('/', '/admin/dashboard');
    Route::view('/login', 'admin.login')->name('login');
    Route::view('/dashboard', 'admin.dashboard')->name('dashboard');
    Route::view('/doctors', 'admin.doctors')->name('doctors');
    Route::view('/users', 'admin.users')->name('users');
    Route::view('/plans', 'admin.plans')->name('plans');
    Route::view('/payments', 'admin.payments')->name('payments');
});