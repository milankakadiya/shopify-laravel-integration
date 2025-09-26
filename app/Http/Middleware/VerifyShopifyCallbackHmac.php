<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class VerifyShopifyCallbackHmac
{
    public function handle(Request $request, Closure $next)
    {
        $hmac = $request->query('hmac');
        if (!$hmac) abort(403, 'Missing HMAC');

        $params = collect($request->query())
            ->except(['hmac', 'signature'])
            ->map(function ($v, $k) { return $k.'='.implode(',', (array)$v); })
            ->sort()
            ->implode('&');

        $computed = hash_hmac('sha256', $params, config('shopify.secret'));
        // Shopify's query HMAC is hex, not base64 (different to webhook). Compare safely:
        if (!hash_equals($hmac, $computed)) {
            abort(401, 'Invalid HMAC');
        }

        return $next($request);
    }
}
