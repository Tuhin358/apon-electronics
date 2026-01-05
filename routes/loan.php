<?php

use App\Http\Controllers\Backend\LoanController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('backend.')->group(function () {

    // ===================================
    // LOAN MANAGEMENT ROUTES (LoanController)
    // ===================================
    Route::resource('loans', LoanController::class);


  // Repayment route (already provided)
    Route::post('loans/{loan}/repay', [LoanController::class, 'repay'])
    ->name('loans.repay');

    // Repayment Deletion/Reversal Route
    // Use LoanRepayment model binding
    Route::delete('repayments/{repayment}', [LoanController::class, 'repay_delete'])
    ->name('repayments.destroy');


});
