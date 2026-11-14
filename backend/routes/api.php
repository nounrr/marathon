<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MetaController;
use App\Http\Controllers\Api\V1\ParticipantController;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API REST — préfixe /api/v1 (section 11 du cahier des charges)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->middleware(SetLocale::class)->group(function (): void {
    Route::get('/ping', [MetaController::class, 'ping'])->name('api.v1.ping');
    Route::get('/config', [MetaController::class, 'config'])->name('api.v1.config');

    // Comptes
    Route::middleware('throttle:auth')->group(function (): void {
        Route::post('/auth/register', [AuthController::class, 'register']);
        Route::post('/auth/login', [AuthController::class, 'login']);
        Route::post('/auth/password/forgot', [AuthController::class, 'forgotPassword']);
        Route::post('/auth/password/reset', [AuthController::class, 'resetPassword']);
    });

    require __DIR__.'/api/public.php';

    Route::middleware(['auth:sanctum', EnsureAccountIsActive::class])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::middleware('throttle:otp')->group(function (): void {
            Route::post('/auth/otp/send', [AuthController::class, 'sendOtp']);
            Route::post('/auth/otp/verify', [AuthController::class, 'verifyOtp']);
        });

        Route::get('/me', [MeController::class, 'show']);
        Route::patch('/me', [MeController::class, 'update']);
        Route::delete('/me', [MeController::class, 'destroy']);

        Route::get('/me/participants', [ParticipantController::class, 'index']);
        Route::post('/me/participants', [ParticipantController::class, 'store']);
        Route::patch('/me/participants/{participant}', [ParticipantController::class, 'update']);

        Route::post('/devices', [DeviceController::class, 'store']);
        Route::delete('/devices', [DeviceController::class, 'destroy']);

        require __DIR__.'/api/authenticated.php';
    });
});
