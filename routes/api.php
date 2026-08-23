<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;

// ─────────────────────────────────────────────
// Public Routes
// ─────────────────────────────────────────────
Route::get('/products',      [ProductController::class, 'index']);
Route::get('/products/{id}', [ProductController::class, 'show']);
Route::post('/register',     [AuthController::class, 'register']);
Route::post('/login',        [AuthController::class, 'login']);
Route::get('/auth/google',          [AuthController::class, 'redirectToGoogle']);
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback']);

// ─────────────────────────────────────────────
// Authenticated Routes (Sanctum)
// ─────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::get('/user',    [AuthController::class, 'getUser']);
    Route::put('/user',    [AuthController::class, 'updateUser']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Cart
    Route::get('/cart',           [CartController::class, 'index']);
    Route::post('/cart',          [CartController::class, 'store']);
    Route::put('/cart/{id}',      [CartController::class, 'update']);
    Route::delete('/cart/{id}',   [CartController::class, 'destroy']);
    Route::delete('/cart',        [CartController::class, 'clear']);

    // Orders
    Route::get('/orders',      [OrderController::class, 'index']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);
    Route::post('/orders',     [OrderController::class, 'store']);

    // Razorpay Payment
    Route::post('/create-order',    [PaymentController::class, 'createOrder']);
    Route::post('/verify-payment',  [PaymentController::class, 'verifyPayment']);

});

// ─────────────────────────────────────────────
// Admin Routes (Sanctum + admin middleware)
// ─────────────────────────────────────────────
Route::middleware(['auth:sanctum', 'admin'])->group(function () {

    // Product management
    Route::post('/products',              [ProductController::class, 'store']);
    Route::put('/products/{id}',          [ProductController::class, 'update']);
    Route::delete('/products/{id}',       [ProductController::class, 'destroy']);
    Route::patch('/products/{id}/stock',  [ProductController::class, 'updateStock']);

    // Order management
    Route::get('/admin/orders',           [OrderController::class, 'adminIndex']);
    Route::put('/orders/{id}/status',     [OrderController::class, 'updateStatus']);

    // Customers
    Route::get('/admin/customers',        [AuthController::class, 'getCustomers']);

    // Dashboard
    Route::get('/dashboard/stats',        [OrderController::class, 'dashboardStats']);

});
