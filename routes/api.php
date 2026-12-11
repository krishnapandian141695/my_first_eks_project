<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\MerchantController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\UsageController;
use App\Http\Controllers\Api\DashboardController;

Route::apiResource('merchants', MerchantController::class);
Route::apiResource('plans', PlanController::class);
Route::apiResource('customers', CustomerController::class);
Route::apiResource('subscriptions', SubscriptionController::class);

Route::post('/usage', [UsageController::class, 'store'])
    ->middleware(['idempotency.required', 'throttle:usage-endpoint']);

Route::get('/merchants/{merchant}/dashboard', [DashboardController::class, 'show']);