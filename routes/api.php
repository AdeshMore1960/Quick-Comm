<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AdminController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout']); // optional but useful

// Public product browsing
Route::get('/products', [ProductController::class, 'index']);
Route::get('/product/{id}', [ProductController::class, 'show']);

/*
|--------------------------------------------------------------------------
| Authenticated User Routes (JWT Protected)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:api')->group(function () {

    // Profile
    Route::get('/profile', [UserController::class, 'profile']);
    Route::post('/profile', [UserController::class, 'updateProfile']);

    // Cart
    Route::post('/cart', [CartController::class, 'addToCart']);
    Route::get('/cart', [CartController::class, 'viewCart']);
    Route::delete('/cart/{id}', [CartController::class, 'removeFromCart']);

    // Checkout & Orders
    Route::post('/checkout', [OrderController::class, 'checkout']);
    Route::get('/orders', [OrderController::class, 'userOrders']);
});

/*
|--------------------------------------------------------------------------
| Admin Routes (JWT Protected + Admin Middleware)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:api', 'admin'])->prefix('admin')->group(function () {

    // Product Management
    Route::get('/products', [AdminProductController::class, 'index']);
    Route::post('/products', [AdminProductController::class, 'store']);
    Route::put('/products/{id}', [AdminProductController::class, 'update']);
    Route::delete('/products/{id}', [AdminProductController::class, 'destroy']);
    Route::get('/products/{id}', [AdminProductController::class, 'show']);

    // User Management
    Route::get('/users', [AdminController::class, 'listUsers']);
    Route::get('/user/{id}', [AdminController::class, 'viewUser']);
    Route::put('/user/{id}', [AdminController::class, 'updateUser']);
    Route::delete('/user/{id}', [AdminController::class, 'deleteUser']);
    Route::post('/user/{id}/ban', [AdminController::class, 'banUser']);
    Route::post('/user/{id}/unban', [AdminController::class, 'unbanUser']);

    // Order Management
    Route::get('/orders', [AdminController::class, 'listAllOrders']);
    Route::get('/order/{id}', [AdminController::class, 'viewOrder']);
    Route::put('/order/{id}/status', [AdminController::class, 'updateOrderStatus']);
    Route::delete('/order/{id}', [AdminController::class, 'deleteOrder']);
});


