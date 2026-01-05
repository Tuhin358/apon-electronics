<?php

use App\Http\Controllers\Backend\PeopleController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('backend.')->middleware(['auth'])->group(function () {

    // People (General) CRUD
    // URL: /admin/people (backend.people.index)
    Route::resource('people', PeopleController::class)->names('people');
});
