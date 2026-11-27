<?php
// راوتس الـ API — throttle:3,1 يعني 3 طلبات في الدقيقة لكل مستخدم (نفس RateLimiter بتاعنا)
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:3,1');
Route::get('/orders', [OrderController::class, 'index']);
