<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CreditAccountController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Autenticación Local
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Rutas protegidas por sesión activa (Roles: admin y ventas)
Route::middleware(['auth', 'role:admin,ventas'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Terminal POS (Ventas + Admin)
    Route::prefix('pos')->name('pos.')->group(function () {
        Route::get('/', [PosController::class, 'index'])->name('index');
        Route::get('/movil', [PosController::class, 'mobile'])->name('mobile');
        Route::get('/barcode', [PosController::class, 'lookupBarcode'])->name('barcode');
        Route::post('/checkout', [PosController::class, 'store'])->name('store');
        Route::post('/cash-drawer/open', [PosController::class, 'openCashDrawer'])->name('cash-drawer.open');
        Route::post('/printer/test', [PosController::class, 'testPrinter'])->name('printer.test');
        Route::get('/sales/{sale}/receipt', [PosController::class, 'showReceipt'])->name('receipt.show');
        Route::post('/sales/{sale}/print', [PosController::class, 'printReceipt'])->name('receipt.print');
    });

    // Cartera & Abonos (Ventas + Admin)
    Route::prefix('credits')->name('credits.')->group(function () {
        Route::get('/', [CreditAccountController::class, 'index'])->name('index');
        Route::get('/collection-report', [CreditAccountController::class, 'collectionReport'])->name('collection-report');
        Route::post('/', [CreditAccountController::class, 'store'])->name('store');
        Route::put('/{creditAccount}/schedule', [CreditAccountController::class, 'updateSchedule'])->name('schedule.update');
        Route::post('/customers/{customer}/schedule', [CreditAccountController::class, 'updateCustomerSchedule'])->name('customers.schedule.update');
        Route::post('/customers/{customer}/payments', [CreditAccountController::class, 'storeCustomerPayment'])->name('customers.payments.store');
        Route::post('/{creditAccount}/payments', [CreditAccountController::class, 'storePayment'])->name('payments.store');
        Route::get('/payments/{payment}/receipt', [CreditAccountController::class, 'showReceipt'])->name('payments.receipt');
        Route::post('/payments/{payment}/print', [CreditAccountController::class, 'printReceipt'])->name('payments.print');
    });

    // Crear cliente rápido desde POS o módulo Clientes (Ventas + Admin)
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');

    // Devolución parcial o total de productos de una factura (ajusta stock, factura, cartera y cuotas)
    Route::post('/sales/{sale}/return', [SaleController::class, 'returnItems'])->name('sales.return');

    // Módulos exclusivos de Administrador (rol: admin)
    Route::middleware('role:admin')->group(function () {
        Route::resource('products', ProductController::class)->only(['index', 'store', 'update']);

        Route::prefix('brands')->name('brands.')->group(function () {
            Route::get('/', [BrandController::class, 'index'])->name('index');
            Route::post('/', [BrandController::class, 'store'])->name('store');
            Route::put('/{brand}', [BrandController::class, 'update'])->name('update');
            Route::patch('/{brand}/toggle', [BrandController::class, 'toggle'])->name('toggle');
            Route::delete('/{brand}', [BrandController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('promotions')->name('promotions.')->group(function () {
            Route::get('/', [PromotionController::class, 'index'])->name('index');
            Route::post('/', [PromotionController::class, 'store'])->name('store');
            Route::patch('/{promotion}/toggle', [PromotionController::class, 'toggle'])->name('toggle');
            Route::delete('/{promotion}', [PromotionController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('inventory')->name('inventory.')->group(function () {
            Route::get('/', [InventoryController::class, 'index'])->name('index');
            Route::post('/movements', [InventoryController::class, 'storeMovement'])->name('movements.store');
        });

        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');

        Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
        Route::put('/sales/{sale}', [SaleController::class, 'update'])->name('sales.update');
        Route::get('/credits/payments', [CreditAccountController::class, 'paymentsHistory'])->name('credits.payments.index');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/', [UserController::class, 'index'])->name('index');
            Route::post('/', [UserController::class, 'store'])->name('store');
            Route::put('/{user}', [UserController::class, 'update'])->name('update');
            Route::patch('/{user}/toggle', [UserController::class, 'toggle'])->name('toggle');
        });
    });
});
