<?php

use App\Http\Controllers\Api\V1\AnggaranUnitController;
use App\Http\Controllers\Api\V1\KepalaBiro2DashboardController;
use App\Http\Controllers\Api\V1\SupplierController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/dashboard/kepala-biro-2', KepalaBiro2DashboardController::class)
        ->name('api.v1.dashboard.kepala-biro-2');

    Route::get('/anggaran', [AnggaranUnitController::class, 'index'])
        ->name('api.v1.anggaran.index');
    Route::post('/anggaran', [AnggaranUnitController::class, 'store'])
        ->name('api.v1.anggaran.store');
    Route::put('/anggaran/{anggaranUnit}', [AnggaranUnitController::class, 'update'])
        ->name('api.v1.anggaran.update');

    Route::get('/supplier', [SupplierController::class, 'index'])
        ->name('api.v1.supplier.index');
    Route::post('/supplier', [SupplierController::class, 'store'])
        ->name('api.v1.supplier.store');
    Route::put('/supplier/{supplier}', [SupplierController::class, 'update'])
        ->name('api.v1.supplier.update');
    Route::delete('/supplier/{supplier}', [SupplierController::class, 'destroy'])
        ->name('api.v1.supplier.destroy');
});
