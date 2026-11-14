<?php

use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\RaceController;
use App\Http\Controllers\Api\V1\RegistrationController;
use App\Http\Controllers\Api\V1\TransferController;
use Illuminate\Support\Facades\Route;

// Inscriptions et paiement
Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders/{order}', [OrderController::class, 'show']);
Route::post('/orders/{order}/checkout', [OrderController::class, 'checkout']);
Route::get('/orders/{order}/receipt', [OrderController::class, 'receipt']);
Route::post('/promo-codes/check', [RaceController::class, 'checkPromo']);
Route::post('/races/{race}/waitlist', [RaceController::class, 'joinWaitlist']);

Route::get('/me/registrations', [RegistrationController::class, 'index']);
Route::get('/registrations/{registration}', [RegistrationController::class, 'show']);
Route::post('/registrations/{registration}/certificate', [RegistrationController::class, 'uploadCertificate'])->middleware('throttle:uploads');
Route::post('/staff/bibs/scan', [RegistrationController::class, 'scanBib']);

Route::get('/me/transfers', [TransferController::class, 'incoming']);
Route::post('/registrations/{registration}/transfer', [TransferController::class, 'store']);
Route::post('/transfers/{transfer}/accept', [TransferController::class, 'accept']);
