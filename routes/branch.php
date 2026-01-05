<?php

use App\Http\Controllers\Backend\BranchController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('branches.')->group(function () {
    Route::resource('branches', BranchController::class);
});
