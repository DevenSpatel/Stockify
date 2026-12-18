<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StockInController;
use App\Http\Controllers\StockOutController;
use App\Http\Controllers\StockTransactionController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'admin'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::resource('categories', CategoryController::class);
    Route::resource('suppliers', SupplierController::class)->withTrashed(['show']);
    Route::patch('/suppliers/{supplier}/restore', [SupplierController::class, 'restore'])
        ->withTrashed()
        ->name('suppliers.restore');
    Route::resource('products', ProductController::class)->withTrashed(['show']);
    Route::patch('/products/{product}/restore', [ProductController::class, 'restore'])
        ->withTrashed()
        ->name('products.restore');
    Route::patch('/products/{product}/threshold', [ProductController::class, 'updateThreshold'])->name('products.threshold.update');

    Route::get('/stock-in', [StockInController::class, 'index'])->name('stock-in.index');
    Route::post('/stock-in', [StockInController::class, 'store'])->name('stock-in.store');

    Route::get('/stock-out', [StockOutController::class, 'index'])->name('stock-out.index');
    Route::post('/stock-out', [StockOutController::class, 'store'])->name('stock-out.store');

    Route::get('/stock-transactions', [StockTransactionController::class, 'index'])->name('stock-transactions.index');
    Route::get('/stock-transactions/export', [StockTransactionController::class, 'export'])->name('stock-transactions.export');
    Route::get('/stock-transactions/{stockTransaction}', [StockTransactionController::class, 'show'])->name('stock-transactions.show');

    Route::prefix('reports')->name('reports.')->group(function (): void {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/inventory', [ReportController::class, 'inventory'])->name('inventory');
        Route::get('/inventory/export', [ReportController::class, 'exportInventory'])->name('inventory.export');
        Route::get('/stock-in', [ReportController::class, 'stockIn'])->name('stock-in');
        Route::get('/stock-in/export', [ReportController::class, 'exportStockIn'])->name('stock-in.export');
        Route::get('/stock-out', [ReportController::class, 'stockOut'])->name('stock-out');
        Route::get('/stock-out/export', [ReportController::class, 'exportStockOut'])->name('stock-out.export');
        Route::get('/stock-movement', [ReportController::class, 'stockMovement'])->name('stock-movement');
        Route::get('/low-stock', [ReportController::class, 'lowStock'])->name('low-stock');
        Route::get('/valuation', [ReportController::class, 'valuation'])->name('valuation');
        Route::post('/valuation/export', [ReportController::class, 'exportValuation'])->name('valuation.export');
        Route::get('/valuation/exports/{valuationExport}', [ReportController::class, 'valuationExportStatus'])->name('valuation.exports.show');
        Route::get('/valuation/exports/{valuationExport}/download', [ReportController::class, 'downloadValuationExport'])->name('valuation.exports.download');
    });

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile.update');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password.update');
});
