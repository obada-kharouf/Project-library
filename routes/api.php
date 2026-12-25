<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\MeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Owner;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentInfoController;
use App\Http\Controllers\StatsController;
use Illuminate\Support\Facades\Route;

Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('auth/otp/verify', [AuthController::class, 'verify'])->middleware('throttle:10,1');
Route::post('auth/otp/resend', [AuthController::class, 'resend'])->middleware('throttle:10,1');
Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('auth/password/forgot', [AuthController::class, 'forgotPassword'])->middleware('throttle:10,1');
Route::post('auth/password/verify', [AuthController::class, 'verifyResetCode'])->middleware('throttle:10,1');
Route::post('auth/password/reset', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1');
Route::get('categories', [CategoryController::class, 'index']);
Route::get('books', [BookController::class, 'index']);
Route::get('books/{book}', [BookController::class, 'show'])->whereNumber('book');
Route::middleware('auth:sanctum')->group(function () {
    Route::get('payment-info', PaymentInfoController::class);
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::post('notifications/read-all', [NotificationController::class, 'readAll']);
    Route::post('notifications/{id}/read', [NotificationController::class, 'read'])->whereNumber('id');
    Route::middleware('role:reader')->group(function () {
        Route::get('orders', [OrderController::class, 'index']);
        Route::post('orders', [OrderController::class, 'store']);
        Route::get('orders/{order}', [OrderController::class, 'show']);
        Route::delete('orders/{order}', [OrderController::class, 'destroy']);
        Route::post('orders/{order}/payment-proof', [OrderController::class, 'paymentProof']);
    });
    Route::get('favorites', [FavoriteController::class, 'index']);
    Route::post('favorites/{book}', [FavoriteController::class, 'store']);
    Route::delete('favorites/{book}', [FavoriteController::class, 'destroy']);
    Route::get('stats/trending', [StatsController::class, 'trending']);
    Route::get('me', [MeController::class, 'show']);
    Route::patch('me', [MeController::class, 'update']);
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::prefix('owner')->middleware('role:owner')->group(function () {
        Route::post('categories', [Owner\CategoryController::class, 'store']);
        Route::get('reports/orders', [Owner\ReportController::class, 'orders']);
        Route::get('books', [Owner\BookController::class, 'index']);
        Route::post('books', [Owner\BookController::class, 'store']);
        Route::get('orders', [Owner\OrderController::class, 'index']);
        Route::patch('orders/{order}/status', [Owner\OrderController::class, 'status']);
        Route::patch('orders/{order}/payment', [Owner\OrderController::class, 'payment']);
        Route::scopeBindings()->group(function () {
            Route::delete('orders/{order}/items/{item}', [Owner\OrderItemController::class, 'destroy']);
            Route::post('orders/{order}/items/{item}/return', [Owner\OrderItemController::class, 'returned']);
        });
    });
});
