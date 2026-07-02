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
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\RazorpayWebhookController;
use App\Http\Controllers\TaxonomyController;
use App\Http\Controllers\AdminTaxonomyController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\ReturnController;
use App\Http\Controllers\InvoiceController;

// Razorpay webhook — no auth middleware, signature verified inside the controller
Route::post('/webhooks/razorpay', [RazorpayWebhookController::class, 'handle']);

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password/{token}', [AuthController::class, 'resetPassword']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{id}', [ProductController::class, 'show']);
Route::get('/products/{id}/reviews', [ReviewController::class, 'index']);
Route::get('/taxonomies/categories', [TaxonomyController::class, 'categories']);

// Public ad endpoints
Route::get('/ads/banners', [AdController::class, 'banners']);
Route::get('/ads/promoted', [AdController::class, 'promoted']);
Route::post('/ads/{id}/click', [AdController::class, 'click']);

// Public coupon endpoints
Route::get('/coupons', [CouponController::class, 'index']);


/*
| Authenticated user
*/
Route::middleware('auth:api')->group(function () {

    Route::post('/coupons/validate', [CouponController::class, 'validateCoupon']);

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
    Route::post('/payment/{orderId}/initiate', [OrderController::class, 'initiateRazorpayOrder']);
    Route::post('/payment/{orderId}', [OrderController::class, 'processPayment']);
    Route::get('/orders', [OrderController::class, 'userOrders']);
    Route::get('/orders/{id}', [OrderController::class, 'showOrder']);

    // Reviews
    Route::post('/products/{id}/reviews', [ReviewController::class, 'store']);
    Route::delete('/products/{id}/reviews', [ReviewController::class, 'destroy']);

    // Seller Application (for users to apply and check status)
    Route::post('/seller/apply', [SellerController::class, 'applySeller']);
    Route::get('/seller/application-status', [SellerController::class, 'checkApplicationStatus']);
    Route::post('/seller/reapply', [SellerController::class, 'reapplySeller']);

    // Returns and Refunds
    Route::post('/orders/{orderId}/return', [ReturnController::class, 'store']);
    Route::get('/returns', [ReturnController::class, 'index']);
    Route::get('/returns/{returnId}', [ReturnController::class, 'show']);
    Route::get('/orders/{orderId}/refund-status', [ReturnController::class, 'refundStatus']);

    // Invoices
    Route::get('/invoices', [InvoiceController::class, 'index']);
    Route::get('/invoices/{orderId}', [InvoiceController::class, 'show']);
    Route::get('/invoices/{orderId}/download', [InvoiceController::class, 'download']);

});

/*
| Admin (guarded)
*/
Route::prefix('admin')->middleware(['auth:api','role:admin'])->group(function () {

    Route::get('/dashboard', [AdminController::class, 'dashboardStats']);

    // 🔥 SELLER PRODUCT REQUESTS
    Route::get('/product-requests', [AdminController::class, 'sellerProductRequests']);
    Route::put('/product-requests/{id}/status', [AdminController::class, 'updateRequestStatus']);

    // 🔥 SELLER APPLICATIONS
    Route::get('/seller-applications', [AdminController::class, 'listSellerApplications']);
    Route::put('/seller-applications/{id}/approve', [AdminController::class, 'approveSeller']);
    Route::put('/seller-applications/{id}/reject', [AdminController::class, 'rejectSeller']);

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

    // taxonomy
    Route::get('/categories', [AdminTaxonomyController::class, 'categoriesIndex']);
    Route::post('/categories', [AdminTaxonomyController::class, 'categoriesStore']);
    Route::put('/categories/{id}', [AdminTaxonomyController::class, 'categoriesUpdate']);
    Route::delete('/categories/{id}', [AdminTaxonomyController::class, 'categoriesDestroy']);

    Route::post('/categories/{categoryId}/subcategories', [AdminTaxonomyController::class, 'subcategoriesStore']);
    Route::put('/subcategories/{id}', [AdminTaxonomyController::class, 'subcategoriesUpdate']);
    Route::delete('/subcategories/{id}', [AdminTaxonomyController::class, 'subcategoriesDestroy']);

    // Returns and Refunds
    Route::get('/returns', [ReturnController::class, 'index']);
    Route::get('/returns/{id}', [ReturnController::class, 'show']);
    Route::put('/returns/{id}/approve', [ReturnController::class, 'approveReturn']);
    Route::put('/returns/{id}/reject', [ReturnController::class, 'rejectReturn']);
    Route::put('/returns/{id}/shipped-back', [ReturnController::class, 'markShippedBack']);
    Route::put('/returns/{id}/received', [ReturnController::class, 'markReceivedBack']);
    Route::put('/returns/{id}/complete', [ReturnController::class, 'completeReturn']);

    // Invoices
    Route::get('/invoices', [InvoiceController::class, 'adminList']);
    Route::put('/invoices/{id}/send', [InvoiceController::class, 'markSent']);
    Route::put('/invoices/{id}/mark-paid', [InvoiceController::class, 'markPaid']);

    // Coupons
    Route::get('/coupons', [AdminController::class, 'listCoupons']);
    Route::post('/coupons', [AdminController::class, 'createCoupon']);
    Route::put('/coupons/{id}', [AdminController::class, 'updateCoupon']);
    Route::delete('/coupons/{id}', [AdminController::class, 'deleteCoupon']);

    // Fraud Management
    Route::get('/fraud-flags', [AdminController::class, 'listFraudFlags']);
    Route::get('/fraud-flags/{id}', [AdminController::class, 'viewFraudFlag']);
    Route::put('/fraud-flags/{id}/review', [AdminController::class, 'reviewFraudFlag']);

    // Audit Logs
    Route::get('/audit-logs', [AdminController::class, 'auditLogs']);
});


/*
| Seller
*/
Route::prefix('seller')->middleware(['auth:api','role:seller'])->group(function () {

    // Dashboard / overview
    Route::get('/dashboard', [SellerController::class, 'myRequests']); // optional summary
    Route::get('/products', [SellerController::class, 'myProducts']);

    // Product Requests
    Route::post('/product-request', [SellerController::class, 'raiseRequest']);
    Route::put('/product-request/{id}', [SellerController::class, 'updateRequest']);
    Route::delete('/product-request/{id}', [SellerController::class, 'deleteRequest']);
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
