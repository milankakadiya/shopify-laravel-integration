<?php

use App\Http\Controllers\ShopifyOAuthController;
use App\Http\Controllers\ProductController;
use App\Http\Middleware\EnsureShopInstalled;
use Illuminate\Support\Facades\Route;

Route::prefix('shopify')->group(function () {
    Route::get('/install', [ShopifyOAuthController::class, 'install'])->name('shopify.install');
    Route::get('/auth/callback', [ShopifyOAuthController::class, 'callback'])->name('shopify.callback');
});

Route::get('/', fn() => view('welcome'));

Route::middleware([EnsureShopInstalled::class])->group(function () {
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::post('/products/sync', [ProductController::class, 'sync'])->name('products.sync');
});
