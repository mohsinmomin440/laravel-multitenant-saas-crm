<?php

use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\LeadApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public API Authentication
    Route::post('/auth/token', [AuthApiController::class, 'login']);

    // Protected API Endpoints (Bearer Sanctum Token)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/revoke', [AuthApiController::class, 'logout']);

        Route::get('/user', function (Request $request) {
            return response()->json([
                'user' => $request->user(),
                'tenant' => app('currentTenant'),
            ]);
        });

        // Leads Engine API
        Route::apiResource('leads', LeadApiController::class);
    });
});
