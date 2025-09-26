<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class VerifyShopifyWebhook
{
    public function handle(Request $request, Closure $next)
    {
        $header = $request->header('X-Shopify-Hmac-Sha256') ?? $request->header('x-shopify-hmac-sha256');
        if (!$header) abort(401, 'Missing HMAC');

        $rawBody = $request->getContent();
        $computed = base64_encode(hash_hmac('sha256', $rawBody, config('shopify.secret'), true));

        // timing-safe compare
        if (!hash_equals($header, $computed)) {
            abort(401, 'Invalid webhook HMAC');
        }
        return $next($request);
    }
}
