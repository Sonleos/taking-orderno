<?php

declare(strict_types=1);

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\OrderTrackingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ChatbotController::class, 'index'])->name('chat.index');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');

    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/actividad', [ActivityLogController::class, 'index'])
    ->middleware('auth')
    ->name('activity.index');

Route::post('/chat/message', [ChatbotController::class, 'send'])
    ->middleware('throttle:chatbot')
    ->name('chat.message');

Route::post('/chat/reset', [ChatbotController::class, 'reset'])
    ->middleware('throttle:chatbot')
    ->name('chat.reset');

Route::get('/pedido', [OrderTrackingController::class, 'index'])->name('orders.track');

Route::post('/pedido', [OrderTrackingController::class, 'search'])
    ->middleware('throttle:tracking')
    ->name('orders.search');
