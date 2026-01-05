<?php

use App\Http\Controllers\Backend\Product\CategoryController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Backend\Product\BrandController;
use App\Http\Controllers\Backend\Product\ColorController;
use App\Http\Controllers\Backend\Product\GradeController;
use App\Http\Controllers\Backend\Product\ProductController;
use App\Http\Controllers\Backend\Product\SizeController;
use App\Http\Controllers\Backend\Product\UomController;
use App\Http\Controllers\Backend\Product\UomTypeController;
use App\Http\Controllers\Backend\ProductDamageController;
use App\Http\Controllers\Backend\StockAdjustmentController;

Route::prefix('admin')->name('admin.')->group(function () {



    // routes/web.php
    Route::get('/category/import', [CategoryController::class, 'import'])->name('category.import');
    Route::post('/category/import', [CategoryController::class, 'importStore'])->name('category.import.store');
    Route::get('/category/download-sample', [CategoryController::class, 'downloadSample'])->name('category.download-sample');

    Route::get('category', [CategoryController::class, 'index'])->name('category.index');
    Route::post('category', [CategoryController::class, 'store'])->name('category.store');
    Route::get('category/{category}/edit', [CategoryController::class, 'edit'])->name('category.edit');
    Route::put('category/{category}', [CategoryController::class, 'update'])->name('category.update');
    Route::delete('category/{category}', [CategoryController::class, 'destroy'])->name('category.destroy');
    Route::get('category/list-html', [CategoryController::class, 'getCategoryList'])->name('category.listHtml');
    Route::post('category/update-structure', [CategoryController::class, 'updateStructure'])->name('category.updateStructure');




    // routes/web.php
    Route::get('/brand/import', [BrandController::class, 'import'])->name('brand.import');
    Route::post('/brand/import', [BrandController::class, 'importStore'])->name('brand.import.store');
    Route::get('/brand/download-sample', [BrandController::class, 'downloadSample'])->name('brand.download-sample');

    Route::get('brand', [BrandController::class, 'index'])->name('brand.index');
    Route::post('brand', [BrandController::class, 'store'])->name('brand.store');
    Route::get('brand/{brand}/edit', [BrandController::class, 'edit'])->name('brand.edit');
    Route::put('brand/{brand}', [BrandController::class, 'update'])->name('brand.update');
    Route::delete('brand/{brand}', [BrandController::class, 'destroy'])->name('brand.destroy');


    Route::get('uom-type', [UomTypeController::class, 'index'])->name('uom-type.index');
    Route::post('uom-type', [UomTypeController::class, 'store'])->name('uom-type.store');
    Route::get('uom-type/{uomType}/edit', [UomTypeController::class, 'edit'])->name('uom-type.edit');
    Route::put('uom-type/{uomType}', [UomTypeController::class, 'update'])->name('uom-type.update');
    Route::delete('uom-type/{uomType}', [UomTypeController::class, 'destroy'])->name('uom-type.destroy');


        // UOM Routes
    Route::get('uom', [UomController::class, 'index'])->name('uom.index');
    Route::post('uom', [UomController::class, 'store'])->name('uom.store');
    Route::get('uom/{uom}/edit', [UomController::class, 'edit'])->name('uom.edit');
    Route::put('uom/{uom}', [UomController::class, 'update'])->name('uom.update');
    Route::delete('uom/{uom}', [UomController::class, 'destroy'])->name('uom.destroy');


      // Size Routes
    Route::get('size', [SizeController::class, 'index'])->name('size.index');
    Route::post('size', [SizeController::class, 'store'])->name('size.store');
    Route::get('size/{size}/edit', [SizeController::class, 'edit'])->name('size.edit');
    Route::put('size/{size}', [SizeController::class, 'update'])->name('size.update');
    Route::delete('size/{size}', [SizeController::class, 'destroy'])->name('size.destroy');



    // Color Routes
    Route::get('color', [ColorController::class, 'index'])->name('color.index');
    Route::post('color', [ColorController::class, 'store'])->name('color.store');
    Route::get('color/{color}/edit', [ColorController::class, 'edit'])->name('color.edit');
    Route::put('color/{color}', [ColorController::class, 'update'])->name('color.update');
    Route::delete('color/{color}', [ColorController::class, 'destroy'])->name('color.destroy');



    // Grade Routes
    Route::get('grade', [GradeController::class, 'index'])->name('grade.index');
    Route::post('grade', [GradeController::class, 'store'])->name('grade.store');
    Route::get('grade/{grade}/edit', [GradeController::class, 'edit'])->name('grade.edit');
    Route::put('grade/{grade}', [GradeController::class, 'update'])->name('grade.update');
    Route::delete('grade/{grade}', [GradeController::class, 'destroy'])->name('grade.destroy');


    //  Product routes
    Route::get('product', [ProductController::class, 'index'])->name('product.index');

        Route::get('product/bulk-upload', [ProductController::class, 'bulkUploadForm'])->name('product.bulk-upload');
    Route::post('product/bulk-upload', [ProductController::class, 'bulkUpload'])->name('product.bulk-upload');
    Route::get('product/download-template', [ProductController::class, 'downloadTemplate'])->name('product.download-template');

    Route::get('product/create', [ProductController::class, 'create'])->name('product.create');
    Route::post('product', [ProductController::class, 'store'])->name('product.store');
    
    // Quick-add product from purchase screen
Route::post('product/quick-store', [ProductController::class, 'quickStore'])
     ->name('product.quickStore');
     
     
    Route::get('product/{product}/edit', [ProductController::class, 'edit'])->name('product.edit');
    Route::put('product/{product}', [ProductController::class, 'update'])->name('product.update');
    Route::delete('product/{product}', [ProductController::class, 'destroy'])->name('product.destroy');
    Route::post('product/restore/{product}', [ProductController::class, 'restore'])->name('product.restore');


    Route::get('/product/compare', [ProductController::class, 'comparePage'])->name('product.compare');
    Route::get('/product/compare/search', [ProductController::class, 'searchProductsForComparison'])->name('product.compare.searchProducts');
    Route::get('/product/compare/{product}/suppliers', [ProductController::class, 'getProductSuppliers'])->name('product.compare.getProductSuppliers');


});


        Route::resource('admin/product/damages', ProductDamageController::class)->names('backend.damage');

        Route::get('admin/product/damage/search-products', [ProductDamageController::class, 'searchProducts'])->name('backend.damage.searchProducts');


    Route::prefix('admin')->group(function () {

          Route::get('stock-adjustments/search-products', [StockAdjustmentController::class, 'searchProducts'])
        ->name('backend.stock-adjustments.searchProducts');
         Route::resource('stock-adjustments', StockAdjustmentController::class)
        ->names('backend.stock-adjustments');

        Route::get('stock-adjustments/{id}', [StockAdjustmentController::class, 'show'])->name('backend.stock-adjustments.show');


});
