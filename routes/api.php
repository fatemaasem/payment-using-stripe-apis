<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/payment/process', [PaymentController::class, 'paymentProcess']);
    Route::post('/cart/add', [CartController::class, 'addToCart']);

});

Route::match(['GET', 'POST'], '/payment/callback', [PaymentController::class, 'callBack']);

