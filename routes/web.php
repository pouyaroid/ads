<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/mini-app', function () {
    return view('mini-app');
});

Route::view('/admin-desk', 'admin-desk')->name('admin.desk');
