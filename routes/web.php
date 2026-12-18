<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\indexController;
use App\Http\Controllers\MainController;

// Authentication routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login_post');
});

Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

// Protected application routes (requires authentication)
Route::middleware('auth')->group(function () {
    Route::get('/', [indexController::class, 'dashboard'])->name('dashboard');
    Route::get('/dashboard', [indexController::class, 'dashboard']);
    Route::get('/add-product', [indexController::class, 'add_product'])->name('add_product');
    Route::post('/add-product', [MainController::class, 'add_product'])->name('add_product_post');  
    Route::get('/add-product/import-sample', [MainController::class, 'download_sample'])->name('add_product_sample');
    Route::get('/add-product/import-sample/csv', [MainController::class, 'download_sample_csv'])->name('add_product_sample_csv');
    Route::post('/add-product/import', [MainController::class, 'import_products'])->name('add_product_import');
    Route::post('/brand-info', [MainController::class, 'brandInfo'])->name('brand_info');
    Route::post('/barcode-check', [MainController::class, 'barcodeCheck'])->name('barcode_check');
    Route::get('/barcode-lookup', [indexController::class, 'barcode_lookup'])->name('barcode_lookup');
    Route::post('/barcode-lookup', [MainController::class, 'barcode_lookup'])->name('barcode_lookup_post');
    Route::get('/barcode', [indexController::class, 'barcodes'])->name('barcodes');
    Route::get('/barcode/{product}', [indexController::class, 'barcode_detail'])->name('barcode_detail');
    Route::get('/stock-management', [indexController::class, 'stock_management'])->name('stock_management');
    Route::get('/stock-management/export/excel', [indexController::class, 'export_stock_excel'])->name('stock_export_excel');
    Route::get('/stock-management/export/pdf', [indexController::class, 'export_stock_pdf'])->name('stock_export_pdf');
    Route::post('/stock-management/update', [MainController::class, 'updateStock'])->name('stock_update');
    Route::post('/stock-management/update-product', [MainController::class, 'updateProduct'])->name('product_update');
    Route::get('/return-product', [indexController::class, 'return_product'])->name('return_product');
    Route::post('/return-product/process', [MainController::class, 'processReturn'])->name('return_process');
    Route::get('/sell-pos', [indexController::class, 'sell_pos'])->name('sell_pos');
    Route::get('/invoice', [indexController::class, 'invoices'])->name('invoice');
    Route::get('/invoice/{product}', [indexController::class, 'invoice_detail'])->name('invoice_detail');
    Route::get('/invoice/order/{orderId}', [indexController::class, 'view_order_invoice'])->name('view_order_invoice');
    Route::post('/invoice/store', [MainController::class, 'invoice_store'])->name('invoice_store');
    Route::post('/invoice/update-discount', [MainController::class, 'updateOrderDiscount'])->name('invoice_update_discount');
    Route::post('/pos/add-item', [MainController::class, 'posAddItem'])->name('pos_add_item');
    Route::post('/pos/checkout', [MainController::class, 'posCheckout'])->name('pos_checkout');
    Route::get('/sales', [indexController::class, 'sales_summary'])->name('sales_summary');
    Route::get('/sales-history', [indexController::class, 'sales_history'])->name('sales_history');
    Route::get('/sales-history/export-gst', [indexController::class, 'export_gst'])->name('sales_history_export_gst');
    Route::get('/report', [indexController::class, 'report'])->name('report');
});

// Customer invoice portal (search by mobile)
Route::get('/customer-invoices', [indexController::class, 'customer_invoices'])->name('customer_invoices');
Route::get('/invoice-search', [indexController::class, 'customer_invoices'])->name('invoice_search');

// These helper routes shell out to Artisan. Migrating + seeding can easily exceed
// PHP's default 60s cap (we saw "Maximum execution time of 60 seconds exceeded"),
// so lift the limit for the duration of the request.
$noTimeLimit = function () {
    @set_time_limit(0);
    if (function_exists('ignore_user_abort')) {
        @ignore_user_abort(true);
    }
};

Route::get('/run-migrations', function () use ($noTimeLimit) {
    $noTimeLimit();
    \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
    return '<pre>' . \Illuminate\Support\Facades\Artisan::output() . '</pre>';
});

Route::get('/run-migrations-fresh-seed', function () use ($noTimeLimit) {
    $noTimeLimit();
    \Illuminate\Support\Facades\Artisan::call('migrate:fresh', [
        '--seed' => true,
        '--force' => true,
    ]);
    return '<pre>' . \Illuminate\Support\Facades\Artisan::output() . '</pre>';
});

Route::get('/run-seed', function () use ($noTimeLimit) {
    $noTimeLimit();
    \Illuminate\Support\Facades\Artisan::call('db:seed', [
        '--force' => true,
    ]);
    return '<pre>' . \Illuminate\Support\Facades\Artisan::output() . '</pre>';
});
