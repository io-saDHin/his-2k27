<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BillingController;
use App\Http\Controllers\Api\V1\IpdController;
use App\Http\Controllers\Api\V1\LabController;
use App\Http\Controllers\Api\V1\PatientController;
use App\Http\Controllers\Api\V1\PharmacyController;
use App\Http\Controllers\Api\V1\QueueController;
use App\Http\Controllers\Api\V1\VisitController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public auth
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    // Token-authed routes
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/otp/verify', [AuthController::class, 'verifyOtp']);

        Route::get('/patients', [PatientController::class, 'index']);
        Route::get('/patients/{patient}', [PatientController::class, 'show']);

        Route::get('/queue', [QueueController::class, 'index']);
        Route::patch('/queue/{opdToken}/status', [QueueController::class, 'updateStatus']);

        Route::get('/visits', [VisitController::class, 'index']);
        Route::get('/visits/{visit}', [VisitController::class, 'show']);
        Route::patch('/visits/{visit}/vitals', [VisitController::class, 'updateVitals']);

        Route::get('/ipd/beds', [IpdController::class, 'beds']);
        Route::get('/ipd/admissions', [IpdController::class, 'admissions']);
        Route::post('/ipd/admissions', [IpdController::class, 'admit']);
        Route::patch('/ipd/admissions/{admission}/discharge', [IpdController::class, 'discharge']);

        Route::get('/billing/invoices', [BillingController::class, 'invoices']);
        Route::get('/billing/invoices/dues', [BillingController::class, 'dues']);
        Route::get('/billing/invoices/{invoice}', [BillingController::class, 'show']);

        Route::get('/pharmacy/medicines', [PharmacyController::class, 'medicines']);
        Route::get('/pharmacy/sales', [PharmacyController::class, 'sales']);

        Route::get('/lab/orders', [LabController::class, 'orders']);
        Route::get('/lab/orders/{labOrder}', [LabController::class, 'show']);
        Route::get('/lab/analyzer-results', [LabController::class, 'analyzerResults']);
    });
});

// Legacy scaffold endpoint kept for Sanctum smoke tests
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
