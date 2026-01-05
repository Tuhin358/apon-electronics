<?php

use App\Http\Controllers\Backend\CustomerController;
use App\Http\Controllers\Backend\CustomerPaymentController;
use Illuminate\Support\Facades\Route;


// routes/web.php
Route::get('/admin/customers/import', [CustomerController::class, 'import'])->name('backend.customers.import');
Route::post('/admin/customers/import', [CustomerController::class, 'importStore'])->name('backend.customers.import.store');
Route::get('/admin/customers/download-sample', [CustomerController::class, 'downloadSample'])->name('backend.customers.download-sample');


Route::resource('admin/customers', CustomerController::class)
    ->names('backend.customers');


       // New specific routes for customer actions
    Route::get('admin/customers/{customer}/payments', [CustomerController::class, 'showPayments'])->name('backend.customers.payments.show');
    Route::get('admin/customers/{customer}/statement', [CustomerController::class, 'showStatement'])->name('backend.customers.statement');

    // Route for printing individual payment/invoice
    Route::get('admin/customer-payments/{payment}/print', [CustomerPaymentController::class, 'printInvoice'])->name('backend.customer_payments.print_invoice');
    Route::get('admin/customers/{customer}/statement/print', [CustomerController::class, 'printStatement'])->name('backend.customers.statement.print');

    Route::get('admin/customers/{customerId}/sales', [CustomerController::class, 'getCustomerSales'])->name('customers.sales');
