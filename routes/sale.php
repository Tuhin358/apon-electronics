<?php

use App\Http\Controllers\Backend\SaleController;
use App\Http\Controllers\Backend\CustomerPaymentController;
use App\Http\Controllers\Backend\DirectSaleReturnController;
use App\Http\Controllers\Backend\SaleReturnController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->group(function () {


    // Sales Routes
    Route::get('/sales', [SaleController::class, 'index'])->name('backend.sales.index');
    Route::get('/sales/create', [SaleController::class, 'create'])->name('backend.sales.create');
    Route::get('/pos', [SaleController::class, 'pos'])->name('backend.pos.index');
    Route::post('/sales', [SaleController::class, 'store'])->name('backend.sales.store');
    Route::get('/sales/get-data', [SaleController::class, 'getData'])->name('backend.sales.getData');
    Route::get('/sales/search-products', [SaleController::class, 'searchProducts'])->name('backend.sales.searchProducts');
    Route::get('/sales/customer-due', [SaleController::class, 'getCustomerDue'])->name('backend.sales.getCustomerDue');

    // New Routes for Edit and Delete
    Route::get('/sales/{sale}/edit', [SaleController::class, 'edit'])->name('backend.sales.edit');
    Route::put('/sales/{sale}', [SaleController::class, 'update'])->name('backend.sales.update');
    Route::delete('/sales/{sale}', [SaleController::class, 'destroy'])->name('backend.sales.destroy');
    Route::get('/sales/{sale}/view', [SaleController::class, 'show'])->name('backend.sales.show');
    // Customer Payments Routes
    Route::get('/customer-payments', [CustomerPaymentController::class, 'index'])->name('backend.customer_payments.index');
    Route::get('/customer-payments/create', [CustomerPaymentController::class, 'create'])->name('backend.customer_payments.create');
    Route::post('/customer-payments', [CustomerPaymentController::class, 'store'])->name('backend.customer_payments.store');
    Route::get('/customer-payments/get-data', [CustomerPaymentController::class, 'getData'])->name('backend.customer_payments.getData');


    Route::as('backend.')->group(function () {
    Route::get('/sale-returns', [SaleReturnController::class, 'index'])->name('sale_returns.index');
    Route::get('/sale-returns/create', [SaleReturnController::class, 'create'])->name('sale_returns.create');
    Route::post('/sale-returns', [SaleReturnController::class, 'store'])->name('sale_returns.store');
    Route::get('/sale-returns/{saleReturn}/edit', [SaleReturnController::class, 'edit'])->name('sale_returns.edit');
    Route::put('/sale-returns/{saleReturn}', [SaleReturnController::class, 'update'])->name('sale_returns.update');
    Route::delete('/sale-returns/{saleReturn}', [SaleReturnController::class, 'destroy'])->name('sale_returns.destroy');
    Route::get('/sale-returns/get-sale-details', [SaleReturnController::class, 'getSaleDetails'])->name('sale_returns.getSaleDetails');



    // routes/web.php বা আপনার admin route file-এ
    Route::get('/sales/{id}/invoice', [SaleController::class, 'printInvoice'])->name('sales.print.invoice');
    Route::get('/sales/{id}/chalan', [SaleController::class, 'printChalan'])->name('sales.print.chalan');
    Route::get('/sales/{id}/invoice-with-calan', [SaleController::class, 'printInvoiceWithChalan'])->name('sales.print.invoice_with_calan');

    });
});

// routes/web.php

Route::prefix('admin')->name('backend.')->group(function () {
    Route::resource('direct_sale_returns', DirectSaleReturnController::class);
    Route::get('direct-sale-returns/get-sales', [DirectSaleReturnController::class, 'getCustomerSales'])
        ->name('direct_sale_returns.get_sales');
    Route::post('direct-sale-returns/load', [DirectSaleReturnController::class, 'getCustomerSales'])
        ->name('direct_sale_returns.get_customer_sales');
});
