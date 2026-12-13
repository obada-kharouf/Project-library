<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\OrderController;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/register', [AccountController::class, 'register'])->middleware('throttle:10,1');
    Route::post('auth/login', [AccountController::class, 'login'])->middleware('throttle:10,1');
    Route::get('categories', [CatalogController::class, 'categories']);
    Route::get('books', [CatalogController::class, 'books']);
    Route::get('books/{book}', fn (Book $book) => $book->load('category'));
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('orders', [OrderController::class, 'index']);
        Route::post('orders', [OrderController::class, 'store']);
        Route::get('orders/{order}', [OrderController::class, 'show']);
        Route::patch('orders/{order}/status', [OrderController::class, 'status']);
        Route::patch('orders/{order}/payment', [OrderController::class, 'payment'])->middleware('can:owner');
        Route::post('orders/{order}/items/{item}/return', [OrderController::class, 'returned'])->middleware('can:owner');
        Route::get('me/archive', [OrderController::class, 'archive']);
        Route::get('notifications', [LibraryController::class, 'notifications']);
        Route::middleware('can:borrower')->group(function () {
            Route::patch('orders/{order}/items/{item}/due-date', [OrderController::class, 'dueDate'])->whereNumber('item');
            Route::get('favorites', [LibraryController::class, 'favorites']);
            Route::match(['put', 'delete'], 'favorites/{book}', [LibraryController::class, 'favorite']);
        });
        Route::get('reports/{report}', [LibraryController::class, 'reports'])->whereIn('report', ['borrowed-books', 'orders'])->middleware('can:owner');
        Route::get('me', fn (Request $r) => $r->user());
        Route::patch('me', [AccountController::class, 'update']);
        Route::post('auth/logout', [AccountController::class, 'logout']);
        Route::post('books', [CatalogController::class, 'store'])->middleware('can:owner');
        Route::post('categories', function (Request $request) {
            return Category::create($request->validate(['name' => 'required|string|max:255|unique:categories']));
        })->middleware('can:owner');
    });
});
