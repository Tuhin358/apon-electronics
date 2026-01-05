<?php

use App\Http\Controllers\Backend\Auth\LoginController;
use App\Http\Controllers\Backend\DashboardController;
use App\Http\Controllers\Backend\Owner\OwnerController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name("submit_login");
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');



Route::get('/', [DashboardController::class, 'index'])->middleware('auth')->name("dashboard");
Route::get('/admin', [DashboardController::class, 'index'])->middleware('auth')->name('admin.dashboard');

// KPI-তে ক্লিক করলে ডিটেইল রিপোর্ট
Route::get('/admin/dashboard/report/{report_key}', [DashboardController::class, 'dashboardReportDetails'])->name('admin.dashboard.report.details');



require __DIR__ . "/user.php";
require __DIR__ . "/settings.php";
require __DIR__ . "/branch.php";
require __DIR__ . "/accounting.php";
require __DIR__ . "/expense.php";
require __DIR__ . "/owner.php";
require __DIR__ . "/people.php";
require __DIR__ . "/loan.php";
require __DIR__ . "/hrm.php";
require __DIR__ . "/product.php";
require __DIR__ . "/supplier.php";
require __DIR__ . "/purchase.php";
require __DIR__ . "/customer.php";
require __DIR__ . "/sale.php";
require __DIR__ . "/payment.php";
require __DIR__ . "/report.php";

