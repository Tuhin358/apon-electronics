<?php

use App\Http\Controllers\Backend\PurchaseController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Backend\PurchaseReturnController;

Route::group(['prefix' => 'admin'], function () {
    // Purchase Routes
    Route::get('/purchases/import', [PurchaseController::class, 'import'])->name('backend.purchase.import');
    Route::post('/purchases/import', [PurchaseController::class, 'importStore'])->name('backend.purchase.import.store');
    Route::get('/purchases/download-sample', [PurchaseController::class, 'downloadSample'])->name('backend.purchase.download-sample');
    Route::get('/purchases', [PurchaseController::class, 'index'])->name('backend.purchase.index');
    Route::get('/purchases/data', [PurchaseController::class, 'getData'])->name('backend.purchase.data');
    Route::get('/purchases/create', [PurchaseController::class, 'create'])->name('backend.purchase.create');
    Route::get('/purchases/invoice/{id}', [PurchaseController::class, 'invoice'])->name('backend.purchase.invoice');
    Route::post('/purchases', [PurchaseController::class, 'store'])->name('backend.purchase.store');
    Route::get('/purchases/{id}', [PurchaseController::class, 'show'])->name('backend.purchase.show');
    Route::get('/purchases/{id}/edit', [PurchaseController::class, 'edit'])->name('backend.purchase.edit');
    Route::put('/purchases/{id}', [PurchaseController::class, 'update'])->name('backend.purchase.update');
    Route::delete('/purchases/{id}', [PurchaseController::class, 'destroy'])->name('backend.purchase.destroy');
    Route::get('/products/search', [PurchaseController::class, 'searchProducts'])->name('backend.products.search');
    Route::get('/suppliers/due', [PurchaseController::class, 'getSupplierDue'])->name('backend.suppliers.due');

    // Purchase Return - Single Page
    Route::group(['prefix' => 'purchase-return', 'as' => 'backend.purchase.return.'], function () {
        Route::get('/', [PurchaseReturnController::class, 'index'])->name('index');
        Route::get('/create', [PurchaseReturnController::class, 'create'])->name('create');
        Route::post('/store', [PurchaseReturnController::class, 'store'])->name('store');
        Route::get('/get-purchases', [PurchaseReturnController::class, 'getPurchases'])->name('get.purchases');
        Route::get('/get-purchase-items/{id}', [PurchaseReturnController::class, 'getPurchaseItems'])->name('get.purchase.items');
    });
});