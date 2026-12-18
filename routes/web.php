<?php

use App\Http\Controllers\PaymentController;
use App\Http\Controllers\RazorpayWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PaymentController::class, 'create'])->name('checkout');
Route::post('/payments', [PaymentController::class, 'store'])->middleware('throttle:10,1')->name('payments.store');
Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
Route::post('/payments/{payment}/verify', [PaymentController::class, 'verify'])->name('payments.verify');

Route::post('/webhooks/razorpay', RazorpayWebhookController::class)->name('webhooks.razorpay');
