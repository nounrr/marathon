<?php

use App\Http\Controllers\Admin\ExportController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

// Exports du panneau d'administration (session du panneau, rôle vérifié dans le contrôleur).
Route::middleware('auth')->prefix('admin/exports')->name('admin.exports.')->group(function (): void {
    Route::get('/registrations.{format}', [ExportController::class, 'registrations'])->name('registrations');
    Route::get('/posts.csv', [ExportController::class, 'posts'])->name('posts');
});

// La page de connexion est celle du panneau Filament.
Route::redirect('/login', '/admin/login')->name('login');
