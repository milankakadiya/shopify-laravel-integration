<?php

namespace App\Http\Middleware;

use App\Models\Shop;
use Closure;
use Illuminate\Http\Request;

class EnsureShopInstalled
{
    public function handle(Request $request, Closure $next)
    {
        $domain = $request->query('shop') ?? session('shop');
        if (!$domain || !Shop::where('domain', $domain)->exists()) {
            return redirect()->route('shopify.install');
        }
        session(['shop' => $domain]);
        return $next($request);
    }
}
