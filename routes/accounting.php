<?php

use App\Http\Controllers\Backend\AccountController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/accounts')->name('backend.accounts.')->group(function () {
    Route::get('/', [AccountController::class, 'index'])->name('index');
    Route::get('/create', [AccountController::class, 'create'])->name('create');
    Route::post('/store', [AccountController::class, 'store'])->name('store');
    Route::get('/edit/{account}', [AccountController::class, 'edit'])->name('edit');
    Route::put('/update/{account}', [AccountController::class, 'update'])->name('update');
    Route::delete('/destroy/{account}', [AccountController::class, 'destroy'])->name('destroy');
    Route::get('/transactions/{id}', [AccountController::class, 'transactions'])->name('transactions');
    Route::get('/statement/{account}', [AccountController::class, 'statement'])->name('statement');
    Route::get('/statement/{account}/pdf', [AccountController::class, 'statementPdf'])->name('statement.pdf');
});
