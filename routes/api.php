<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\MeController;
use App\Http\Controllers\Owner;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('auth/otp/verify', [AuthController::class, 'verify'])->middleware('throttle:10,1');
Route::post('auth/otp/resend', [AuthController::class, 'resend'])->middleware('throttle:10,1');
Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::get('categories', [CategoryController::class, 'index']);
Route::get('books', [BookController::class, 'index']);
Route::get('books/{book}', [BookController::class, 'show'])->whereNumber('book');
Route::middleware('auth:sanctum')->group(function () {
    Route::get('orders', [OrderController::class, 'index']);
    Route::post('orders', [OrderController::class, 'store']);
    Route::get('orders/{order}', [OrderController::class, 'show']);
    Route::patch('orders/{order}/status', [OrderController::class, 'status']);
    Route::patch('orders/{order}/payment', [OrderController::class, 'payment'])->middleware('role:owner');
    Route::post('orders/{order}/items/{item}/return', [OrderController::class, 'returned'])->middleware('role:owner');
    Route::get('me/archive', [OrderController::class, 'archive']);
    Route::get('notifications', [LibraryController::class, 'notifications']);
    Route::middleware('role:reader')->group(function () {
        Route::patch('orders/{order}/items/{item}/due-date', [OrderController::class, 'dueDate'])->whereNumber('item');
        Route::get('favorites', [LibraryController::class, 'favorites']);
        Route::match(['put', 'delete'], 'favorites/{book}', [LibraryController::class, 'favorite']);
    });
    Route::get('reports/{report}', [LibraryController::class, 'reports'])->whereIn('report', ['borrowed-books', 'orders'])->middleware('role:owner');
    Route::get('me', [MeController::class, 'show']);
    Route::patch('me', [MeController::class, 'update']);
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::prefix('owner')->middleware('role:owner')->group(function () {
        Route::post('categories', [Owner\CategoryController::class, 'store']);
        Route::get('books', [Owner\BookController::class, 'index']);
        Route::post('books', [Owner\BookController::class, 'store']);
    });
});
