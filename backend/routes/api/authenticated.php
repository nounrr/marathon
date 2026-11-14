<?php

use App\Http\Controllers\Api\V1\ChatController;
use App\Http\Controllers\Api\V1\FeedController;
use App\Http\Controllers\Api\V1\LeadController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\RaceController;
use App\Http\Controllers\Api\V1\RegistrationController;
use App\Http\Controllers\Api\V1\TransferController;
use App\Http\Controllers\Api\V1\VolunteerController;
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

// Bénévoles
Route::get('/volunteer/shifts', [VolunteerController::class, 'shifts']);
Route::get('/volunteer/profile', [VolunteerController::class, 'showProfile']);
Route::post('/volunteer/profile', [VolunteerController::class, 'storeProfile']);
Route::patch('/volunteer/profile', [VolunteerController::class, 'updateProfile']);
Route::get('/volunteer/group', [VolunteerController::class, 'groups']);
Route::get('/volunteer/tasks', [VolunteerController::class, 'tasks']);
Route::patch('/volunteer/tasks/{task}', [VolunteerController::class, 'updateTask']);
Route::get('/volunteer/qr', [VolunteerController::class, 'qr']);
Route::post('/volunteer/help', [VolunteerController::class, 'help']);
Route::get('/volunteer/certificate', [VolunteerController::class, 'certificate']);
Route::get('/volunteer/points', [VolunteerController::class, 'points']);

// Responsable de groupe
Route::get('/lead/groups/{group}/tasks', [LeadController::class, 'tasks']);
Route::post('/lead/groups/{group}/tasks', [LeadController::class, 'storeTask']);
Route::patch('/lead/groups/{group}/tasks/{task}', [LeadController::class, 'updateTask']);
Route::delete('/lead/groups/{group}/tasks/{task}', [LeadController::class, 'destroyTask']);
Route::post('/lead/groups/{group}/checkins', [LeadController::class, 'checkins']);
Route::get('/lead/groups/{group}/attendance', [LeadController::class, 'attendance']);

// Chat
Route::get('/chat/channels', [ChatController::class, 'channels']);
Route::get('/chat/channels/{channel}/messages', [ChatController::class, 'messages']);
Route::post('/chat/channels/{channel}/messages', [ChatController::class, 'send'])->middleware('throttle:chat');
Route::post('/chat/channels/{channel}/read', [ChatController::class, 'read']);
Route::post('/chat/channels/{channel}/mute', [ChatController::class, 'mute']);
Route::post('/chat/channels/{channel}/block', [ChatController::class, 'blockUser']);
Route::post('/chat/messages/{message}/pin', [ChatController::class, 'pin']);
Route::post('/chat/messages/{message}/report', [ChatController::class, 'report']);
Route::post('/chat/messages/{message}/vote', [ChatController::class, 'vote']);
Route::delete('/chat/messages/{message}', [ChatController::class, 'destroy']);

// Publications
Route::post('/posts/{post}/events', [FeedController::class, 'event']);
