<?php

use App\Http\Controllers\Api\ProductApiController;
use App\Http\Controllers\Api\CustomerApiController;
use App\Http\Controllers\Api\TransactionApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return response()->json([
        'id' => $request->user()->id,
        'name' => $request->user()->name,
        'email' => $request->user()->email,
    ]);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('products', ProductApiController::class);
    
    Route::apiResource('customers', CustomerApiController::class);
    
    Route::apiResource('transactions', TransactionApiController::class)->only([
        'index', 'store', 'show', 'update', 'destroy'
    ]);
});
