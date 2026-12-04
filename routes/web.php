<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('admin.ui.login');
});

Route::prefix('admin')->name('admin.ui.')->group(function () {
    Route::view('/login', 'admin.login')->name('login');
    Route::view('/dashboard', 'admin.dashboard')->name('dashboard');
    Route::view('/doctors', 'admin.doctors')->name('doctors');
    Route::view('/users', 'admin.users')->name('users');
    Route::view('/plans', 'admin.plans')->name('plans');
    Route::view('/payments', 'admin.payments')->name('payments');
});