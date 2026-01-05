<?php

use App\Http\Controllers\Backend\SupplierController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/suppliers')
    ->name('backend.supplier.')
    ->group(function () {
        // List suppliers
        Route::get('/', [SupplierController::class, 'index'])
            ->name('index')
            ;

        // Create supplier form
        Route::get('/create', [SupplierController::class, 'create'])
            ->name('create')
           ;

        // Store new supplier
        Route::post('/', [SupplierController::class, 'store'])
            ->name('store')
           ;

        // Get suppliers data (AJAX)
        Route::get('/data', [SupplierController::class, 'getSuppliersData'])
            ->name('data')
           ;

        // Edit supplier form
        Route::get('/{supplier}/edit', [SupplierController::class, 'edit'])
            ->name('edit')
       ;

        // Update supplier
        Route::put('/{supplier}', [SupplierController::class, 'update'])
            ->name('update')
          ;

        // Delete supplier
        Route::delete('/{supplier}', [SupplierController::class, 'destroy'])
            ->name('destroy')
          ;

        // View supplier details
        Route::get('/{supplier}', [SupplierController::class, 'show'])
            ->name('show')
           ;

        // Bind products form
        Route::get('/{supplier}/bind-products', [SupplierController::class, 'bindProductsForm'])
            ->name('bindProducts.form')
          ;

        // Sync products
        Route::post('/{supplier}/sync-products', [SupplierController::class, 'syncProducts'])
            ->name('syncProducts')
           ;

        // Search products (AJAX)
        Route::get('/{supplier}/search-products', [SupplierController::class, 'searchProducts'])
            ->name('searchProducts')
          ;

        // Get supplier banks
        Route::get('/{supplier}/banks', [SupplierController::class, 'getSupplierBanks'])
            ->name('banks')
          ;

    });



    Route::get('/admin/supplier/{supplier}/clear-due', [SupplierController::class, 'clearDueForm'])->name('backend.supplier.clearDue.form');
    Route::post('/admin/supplier/{supplier}/clear-due', [SupplierController::class, 'clearDue'])->name('backend.supplier.clearDue');
    Route::get('/admin/supplier/{supplier}/transactions', [SupplierController::class, 'viewTransactions'])->name('backend.supplier.transactions');
   // **Get Refund Route (New)**
    Route::get('/admin/{supplier}/get-refund', [SupplierController::class, 'getRefundForm'])->name('backend.supplier.getRefund.form');
    // **Get Refund Store Route (New)**
    Route::post('/admin/{supplier}/process-refund', [SupplierController::class, 'processRefund'])->name('backend.supplier.processRefund');
