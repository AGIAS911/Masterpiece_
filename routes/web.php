<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('landing');
Route::view('/portal', 'auth.portal')->name('portal');
Route::view('/login', 'auth.login')->name('login');
Route::view('/register', 'auth.register')->name('register');

Route::get('/admin/login', function () {
    return view('auth.login', ['forcedRole' => 'admin']);
})->name('admin.login');