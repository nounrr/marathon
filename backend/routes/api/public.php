<?php

use App\Http\Controllers\Api\V1\FeedController;
use App\Http\Controllers\Api\V1\FileController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\RaceController;
use Illuminate\Support\Facades\Route;

// Courses
Route::get('/editions/current', [RaceController::class, 'currentEdition']);
Route::get('/races', [RaceController::class, 'index']);
Route::get('/races/{race}', [RaceController::class, 'show']);

// Fil d'accueil (public ou connecté)
Route::get('/feed', [FeedController::class, 'index']);

// Paiement : le callback vient du serveur de la banque, le reste du navigateur ouvert par l'app.
Route::post('/payments/cmi/callback', [PaymentController::class, 'cmiCallback'])->name('payments.cmi.callback');
Route::match(['get', 'post'], '/payments/cmi/return', [PaymentController::class, 'cmiReturn'])->name('payments.cmi.return');
Route::get('/payments/cmi/redirect/{payment}', [PaymentController::class, 'cmiRedirect'])->name('payments.cmi.redirect');
Route::get('/payments/fake/{payment}', [PaymentController::class, 'fakePage'])->name('payments.fake.page');
Route::get('/payments/fake/{payment}/complete', [PaymentController::class, 'fakeComplete'])->name('payments.fake.complete');

// Fichiers privés, par URL signée
Route::middleware('signed')->group(function (): void {
    Route::get('/files/certificates/{certificate}', [FileController::class, 'certificate'])->name('files.certificate');
    Route::get('/files/receipts/{order}', [FileController::class, 'receipt'])->name('files.receipt');
    Route::get('/files/chat/{message}', [FileController::class, 'chatAttachment'])->name('files.chat');
    Route::get('/files/volunteer-certificates/{certificate}', [FileController::class, 'volunteerCertificate'])->name('files.volunteer-certificate');
});
