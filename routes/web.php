<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('landing');
Route::view('/portal', 'auth.portal')->name('portal');

Route::get('/login', function () {
    return view('auth.portal');
})->name('login');

Route::get('/admin/login', function () {
    return view('auth.portal');
})->name('admin.login');