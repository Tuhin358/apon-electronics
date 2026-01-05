<?php

use App\Http\Controllers\Backend\PaymentController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/payments')->name('backend.payments.')->group(function () {
    Route::get('/', [PaymentController::class, 'index'])->name('index');
    Route::get('/create', [PaymentController::class, 'create'])->name('create');
    Route::post('/', [PaymentController::class, 'store'])->name('store');
    Route::get('/{payment}/edit', [PaymentController::class, 'edit'])->name('edit');
    Route::put('/{payment}', [PaymentController::class, 'update'])->name('update');
    Route::delete('/{payment}', [PaymentController::class, 'destroy'])->name('destroy');
    Route::get('/{payment}/print', [PaymentController::class, 'printInvoice'])->name('print');
    Route::post('/account-details', [PaymentController::class, 'getAccountDetails'])->name('account-details');
});
