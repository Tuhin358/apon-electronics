<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Backend\Settings\RoleController;
use App\Http\Controllers\Admin\SettingsController;

Route::group(['prefix' => 'admin/settings/roles', 'as' => 'backend.settings.roles.'], function () {
    Route::get('/', [RoleController::class, 'index'])->name('index');
    Route::get('/{id}/edit', [RoleController::class, 'edit'])->name('edit');
    Route::post('/', [RoleController::class, 'store'])->name('store');
    Route::put('/{id}', [RoleController::class, 'update'])->name('update');
    Route::delete('/{id}', [RoleController::class, 'destroy'])->name('destroy');
    Route::get('/get-role/{id}', [RoleController::class, 'getRole'])->name('get.role');
});



Route::group(['prefix' => 'admin', 'as' => 'admin.'], function () {
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings/general', [SettingsController::class, 'updateGeneral'])->name('settings.update_general');
    Route::post('/settings/invoice', [SettingsController::class, 'updateInvoice'])->name('settings.update_invoice');
});
