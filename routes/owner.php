<?php


use App\Http\Controllers\Backend\Owner\OwnerController;
use App\Http\Controllers\Backend\Owner\OwnerTransactionController;
use Illuminate\Support\Facades\Route;

// সমস্ত অ্যাডমিন-সংক্রান্ত রাউটগুলি এই গ্রুপের অধীনে থাকবে
Route::prefix('admin')->name('backend.')->middleware(['auth'])->group(function () {

    // ১. মালিকদের CRUD (OwnerController থেকে)
    // URL: /admin/owners (backend.owners.index)
    Route::resource('owners', OwnerController::class)->names('owners');


     Route::post('owners/transact', [OwnerTransactionController::class, 'store'])->name('owners.transact');
    Route::delete('owners/transactions/{id}', [OwnerTransactionController::class, 'destroy'])->name('owners.transactions.destroy'); // Existing delete route for transactions
    Route::get('owners/{owner}/transactions', [OwnerTransactionController::class, 'getOwnerTransactions'])->name('owners.get_transactions'); // New route


        Route::get('owners/{owner}/statement', [OwnerTransactionController::class, 'showOwnerStatement'])->name('owners.show_statement'); // Now opens in new view
    Route::get('owners/{owner}/statement/pdf', [OwnerTransactionController::class, 'downloadOwnerStatementPdf'])->name('owners.download_statement_pdf'); // New PDF download route

});
