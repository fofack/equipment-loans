<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\UserActivationController;
use Illuminate\Support\Facades\Route;

Route::get('/health',
    /** Vérifier l'état de l'API */
    fn () => ['status' => 'ok']);

Route::post('/auth/activate', UserActivationController::class);

Route::prefix('auth')->controller(AuthController::class)->group(function () {
    Route::post('/login', 'login')->middleware('throttle:login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', 'me');
        Route::put('/password', 'changePassword');
        Route::post('/logout', 'logout');
    });
});

Route::prefix('members')
    ->controller(MemberController::class)
    ->middleware(['auth:sanctum', 'can:manage-members'])
    ->whereNumber('member')
    ->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::post('/{member}/invitation', 'resendInvitation');
        Route::post('/{member}/deactivate', 'deactivate');
    });
