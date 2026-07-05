<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\PaymentController;

Route::get('/', [PaymentController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [PaymentController::class, 'checkout'])->name('checkout.store');
Route::get('/order/{id}/status', [PaymentController::class, 'status'])->name('order.status');
Route::post('/bakong/webhook', [PaymentController::class, 'webhook'])->name('bakong.webhook');
Route::post('/simulate-webhook', [PaymentController::class, 'simulateWebhook'])->name('bakong.simulate-webhook');

