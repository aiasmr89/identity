<?php

use App\Http\Controllers\api\v1\User\AddressController;
use App\Http\Controllers\api\v1\User\UserController;
use Illuminate\Support\Facades\Route;

Route::controller(UserController::class)->group(function () {
    Route::prefix('users')->name('users.')->group(function () {

        Route::get('/', [UserController::class, 'get'])
            ->name('get');

        Route::get('/{id}', [UserController::class, 'show'])
            ->name('show');

        Route::put('/{id}', 'update')
            ->name('update');
    });
});


Route::controller(UserController::class)->middleware(['auth:sanctum'])->group(function () {

    Route::prefix('user')->name('user.')->group(function () {

        Route::post('create', 'create')
            ->name('create');

    });

});
