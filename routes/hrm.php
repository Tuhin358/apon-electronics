<?php

// routes/web.php (বা যেখানে আপনার admin route আছে)
use App\Http\Controllers\Backend\hrm\DepartmentController;
use App\Http\Controllers\Backend\hrm\EmployeeController;
use App\Http\Controllers\Backend\hrm\EmployeeSalaryController;
use App\Http\Controllers\Backend\hrm\PayrollController;
use App\Http\Controllers\Backend\hrm\SalaryComponentController;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'admin', 'as' => 'admin.'], function () {

    Route::group(['prefix' => 'hrm', 'as' => 'hrm.'], function () {
        Route::resource('departments', DepartmentController::class)->except(['show']);
        Route::resource('employees', EmployeeController::class)->except(['show']);
        Route::resource('salary-components', SalaryComponentController::class)->except(['show']);
        Route::post('salary-components/update-order', [SalaryComponentController::class, 'updateOrder'])->name('salary-components.update-order');




    Route::prefix('employees')->name('employees.')->group(function () {



        Route::post('{employee}/salary-assignment', [EmployeeSalaryController::class, 'store'])
            ->name('salary.store');

        Route::get('{employee}/salary', [EmployeeSalaryController::class, 'index'])
            ->name('salary.index'); // এটি এখন শুধু অ্যামাউন্ট সেট করার জন্য ব্যবহার করা যেতে পারে

        Route::get('{employee}/get-assigned-components', [EmployeeSalaryController::class, 'getAssignedComponents'])
            ->name('get-assigned-components');

    });




    });




});







Route::prefix('admin/hrm/payrolls')->name('admin.hrm.payrolls.')->group(function () {
    Route::get('/', [PayrollController::class, 'index'])->name('index');
    Route::get('/create', [PayrollController::class, 'create'])->name('create');
    Route::post('/generate', [PayrollController::class, 'generate'])->name('generate');
    Route::post('/{payroll}/pay', [PayrollController::class, 'pay'])->name('pay');
    Route::get('/advance/create', [PayrollController::class, 'advanceCreate'])->name('advance.create');
    Route::post('/advance', [PayrollController::class, 'advanceStore'])->name('advance.store');
    Route::get('/fetch-employee-data', [PayrollController::class, 'fetchEmployeeData'])->name('fetchEmployeeData');
});
