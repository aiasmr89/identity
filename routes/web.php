<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', function () {
    return response()->json(['status' => 'loginRequire', 'message' => 'عدم دسترسی'], 422);
})->name('login');
