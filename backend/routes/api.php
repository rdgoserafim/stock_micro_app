<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Product\ProductController;
use App\Http\Controllers\Purchase\PurchaseController;
use App\Http\Controllers\Sale\SaleController;

// Autenticação (públicas / semi-protegidas)
Route::prefix('auth')->group(function () {
    Route::post('login',   [AuthController::class, 'login']);
    Route::post('refresh', [AuthController::class, 'refresh']);
    Route::post('logout',  [AuthController::class, 'logout'])->middleware('auth:sanctum');
});

Route::prefix('v1')->middleware('auth:sanctum')->group(function () {
    // Dashboard
    Route::get('dashboard', [DashboardController::class, 'index']);

    // Produtos
    Route::apiResource('produtos', ProductController::class)->only(['index', 'store']);

    // Compras
    Route::get('compras', [PurchaseController::class, 'index']);
    Route::post('compras', [PurchaseController::class, 'store']);

    // Vendas
    Route::get('vendas', [SaleController::class, 'index']);
    Route::post('vendas', [SaleController::class, 'store']);
    Route::delete('vendas/{id}', [SaleController::class, 'destroy']);
});