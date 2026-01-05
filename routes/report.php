<?php

use App\Http\Controllers\Backend\Report\ProfitReportController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/report')->name('admin.')->group(function () {
    Route::get('/profit-loss', [ProfitReportController::class, 'index'])->name('profit_loss');
    Route::get('/summary', [App\Http\Controllers\Backend\Report\SummaryReportController::class, 'index'])->name('summary');
    Route::get('/sales-vat', [App\Http\Controllers\Backend\Report\SalesVatReportController::class, 'index'])->name('sales_vat');
    Route::get('/customer-ledger', [App\Http\Controllers\Backend\Report\CustomerLedgerController::class, 'index'])->name('customer_ledger');
    Route::get('/supplier-ledger', [App\Http\Controllers\Backend\Report\SupplierLedgerController::class, 'index'])->name('supplier_ledger');
    Route::get('/customer-due', [App\Http\Controllers\Backend\Report\CustomerDueReportController::class, 'index'])->name('customer_due');
    Route::get('/supplier-due', [App\Http\Controllers\Backend\Report\SupplierDueReportController::class, 'index'])->name('supplier_due');
    Route::get('/purchase-report', [App\Http\Controllers\Backend\Report\PurchaseReportController::class, 'index'])->name('purchase_report');
    Route::get('/top-product', [App\Http\Controllers\Backend\Report\TopProductReportController::class, 'index'])->name('top_product_report');
    Route::get('/low-stock', [App\Http\Controllers\Backend\Report\LowStockReportController::class, 'index'])->name('low_stock_report');
    Route::get('/cashbook', [App\Http\Controllers\Backend\Report\CashbookReportController::class, 'index'])->name('cashbook_report');
    Route::get('/stock-report', [App\Http\Controllers\Backend\Report\StockReportController::class, 'index'])->name('stock_report');
});
