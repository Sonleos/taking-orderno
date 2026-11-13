<?php

use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\OrderTrackingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ChatbotController::class, 'index'])->name('chat.index');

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
