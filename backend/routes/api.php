<?php

use App\Http\Controllers\Api\V1\MetaController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API REST — préfixe /api/v1
|--------------------------------------------------------------------------
| Les modules (comptes, inscriptions, bénévoles, chat, publications) ajoutent
| leurs routes ici, étape par étape (section 14 du cahier des charges).
*/

Route::prefix('v1')->middleware(SetLocale::class)->group(function (): void {
    Route::get('/ping', [MetaController::class, 'ping'])->name('api.v1.ping');
    Route::get('/config', [MetaController::class, 'config'])->name('api.v1.config');
});
