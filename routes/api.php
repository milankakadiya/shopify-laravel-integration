<?php

use App\Http\Controllers\ShopifyWebhookController;
use App\Http\Middleware\VerifyShopifyWebhook;
use Illuminate\Support\Facades\Route;

Route::post('/shopify/webhooks', [ShopifyWebhookController::class, 'handle'])->middleware(VerifyShopifyWebhook::class);