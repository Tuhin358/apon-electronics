<?php

use App\Http\Controllers\Backend\ExpenseController;
use App\Http\Controllers\Backend\ExpenseHeadController;
use Illuminate\Support\Facades\Route;


Route::group(['prefix' => 'admin/expense-heads', 'as' => 'backend.expense-heads.'], function () {
    Route::get('/', [ExpenseHeadController::class, 'index'])->name('index');
    Route::post('/', [ExpenseHeadController::class, 'store'])->name('store');

    // New route for fetching data for edit
    Route::get('/{expenseHead}/edit', [ExpenseHeadController::class, 'edit'])->name('edit');

    Route::put('/{expenseHead}', [ExpenseHeadController::class, 'update'])->name('update');
    Route::delete('/{expenseHead}', [ExpenseHeadController::class, 'destroy'])->name('destroy');

    Route::post('/{expense_head}/restore', [ExpenseHeadController::class, 'restore'])->name('restore');
    Route::delete('/{expense_head}/force-delete', [ExpenseHeadController::class, 'forceDelete'])->name('force-delete');

});


Route::prefix('admin/expenses')->name('backend.expenses.')->group(function () {
    Route::get('/', [ExpenseController::class, 'index'])->name('index');
    Route::post('/store', [ExpenseController::class, 'store'])->name('store');
    Route::get('/edit/{id}', [ExpenseController::class, 'edit'])->name('edit');
    Route::put('/update/{id}', [ExpenseController::class, 'update'])->name('update');
    Route::delete('/destroy/{id}', [ExpenseController::class, 'destroy'])->name('destroy');
});

