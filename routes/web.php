<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('landing');
Route::view('/portal', 'auth.portal')->name('portal');
Route::view('/login', 'auth.login')->name('login');
Route::view('/register', 'auth.register')->name('register');

Route::prefix('guardian')->name('guardian.')->group(function () {
    Route::view('/dashboard', 'guardian.dashboard')->name('dashboard');
    Route::view('/doctors', 'guardian.doctors')->name('doctors');
    Route::view('/plans', 'guardian.plans')->name('plans');
});

Route::prefix('doctor')->name('doctor.')->group(function () {
    Route::view('/dashboard', 'doctor.dashboard')->name('dashboard');
    Route::view('/requests', 'doctor.requests')->name('requests');
    Route::view('/appointments', 'doctor.appointments')->name('appointments');
    Route::view('/schedule', 'doctor.schedule')->name('schedule');
    Route::view('/profile', 'doctor.profile')->name('profile');
    Route::view('/plans', 'doctor.plans')->name('plans');
});

Route::prefix('admin')->name('admin.ui.')->group(function () {
    Route::redirect('/', '/admin/dashboard');
    Route::view('/login', 'admin.login')->name('login');
    Route::view('/dashboard', 'admin.dashboard')->name('dashboard');
    Route::view('/doctors', 'admin.doctors')->name('doctors');
    Route::view('/users', 'admin.users')->name('users');
    Route::view('/plans', 'admin.plans')->name('plans');
    Route::view('/payments', 'admin.payments')->name('payments');
});
