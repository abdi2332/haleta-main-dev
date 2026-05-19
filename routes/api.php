<?php

use App\Http\Controllers\User\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(API_GUARD_MIDDLEWARE)
    ->group(function () {
        Route::prefix('/user')
            ->group(function () {
                Route::post('/create-new', [UserController::class, 'createNewUser']);
            });
    });