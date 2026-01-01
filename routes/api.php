<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminAdController;
use App\Http\Controllers\AdController;
use App\Http\Controllers\SellerController;


Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password/{token}', [AuthController::class, 'resetPassword']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{id}', [ProductController::class, 'show']);

// Public ad endpoints
Route::get('/ads/banners', [\App\Http\Controllers\AdController::class, 'banners']);
Route::get('/ads/promoted', [\App\Http\Controllers\AdController::class, 'promoted']);
Route::post('/ads/{id}/click', [\App\Http\Controllers\AdController::class, 'click']);


/*
| Authenticated user
*/
Route::middleware('auth:api')->group(function () {

    // user profile
    Route::get('/profile', [UserController::class, 'profile']);
    Route::put('/profile', [UserController::class, 'updateProfile']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // cart & orders
    Route::get('/cart', [CartController::class, 'index']);
    Route::post('/cart', [CartController::class, 'store']);
    Route::put('/cart/{id}', [CartController::class, 'update']);
    Route::delete('/cart/{id}', [CartController::class, 'destroy']);
    Route::delete('/cart', [CartController::class, 'clear']);

    Route::post('/checkout', [OrderController::class, 'checkout']);
    Route::post('/payment/{orderId}', [OrderController::class, 'processPayment']);
    Route::get('/orders', [OrderController::class, 'userOrders']);
    Route::get('/orders/{id}', [OrderController::class, 'showOrder']);

});

/*
| Admin (guarded)
*/
Route::prefix('admin')->middleware(['auth:api','role:admin'])->group(function () {

    Route::get('/dashboard', [AdminController::class, 'dashboardStats']);

    // 🔥 SELLER PRODUCT REQUESTS
    Route::get('/product-requests', [AdminController::class, 'sellerProductRequests']);
    Route::put('/product-requests/{id}/status', [AdminController::class, 'updateRequestStatus']);

    // products
    Route::get('/products', [AdminController::class, 'index']);
    Route::post('/products', [AdminController::class, 'store']);
    Route::get('/products/{id}', [AdminController::class, 'show']);
    Route::put('/products/{id}', [AdminController::class, 'update']);
    Route::delete('/products/{id}', [AdminController::class, 'destroy']);

    // users
    Route::get('/users', [AdminController::class, 'listUsers']);
    Route::get('/users/{id}', [AdminController::class, 'viewUser']);
    Route::put('/users/{id}', [AdminController::class, 'updateUser']);
    Route::delete('/users/{id}', [AdminController::class, 'deleteUser']);
    Route::post('/users/{id}/ban', [AdminController::class, 'banUser']);
    Route::post('/users/{id}/unban', [AdminController::class, 'unbanUser']);

    // orders
    Route::get('/orders', [AdminController::class, 'listOrders']);
    Route::get('/orders/{id}', [AdminController::class, 'viewOrder']);
    Route::put('/orders/{id}/status', [AdminController::class, 'updateOrderStatus']);
    Route::delete('/orders/{id}', [AdminController::class, 'deleteOrder']);

    // ads
    Route::get('/ads', [AdminAdController::class, 'index']);
    Route::post('/ads', [AdminAdController::class, 'store']);
    Route::get('/ads/{id}', [AdminAdController::class, 'show']);
    Route::put('/ads/{id}', [AdminAdController::class, 'update']);
    Route::delete('/ads/{id}', [AdminAdController::class, 'destroy']);
    Route::post('/ads/{id}/activate', [AdminAdController::class, 'activate']);
    Route::post('/ads/{id}/deactivate', [AdminAdController::class, 'deactivate']);
});


/*
| Seller
*/
Route::prefix('seller')->middleware(['auth:api','role:seller'])->group(function () {

    // Dashboard / overview
    Route::get('/dashboard', [SellerController::class, 'myRequests']); // optional summary

    // Product Requests
    Route::post('/product-request', [SellerController::class, 'raiseRequest']);
    Route::get('/product-requests', [SellerController::class, 'myRequests']);
    Route::get('/product-request/{id}', [SellerController::class, 'viewRequest']);
    Route::post('/product-request/{id}/message', [SellerController::class, 'sendMessage']);

    // Profile
    Route::get('/profile', [SellerController::class, 'getProfile']);
    Route::post('/update-profile', [SellerController::class, 'updateProfile']);

    // Orders
    Route::get('/orders', [SellerController::class, 'getOrders']);
    Route::put('/orders/{id}/status', [SellerController::class, 'updateOrderStatus']);

    Route::get('/earnings' , [SellerController::class, 'earnings']);
});