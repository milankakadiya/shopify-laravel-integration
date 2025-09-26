<?php

namespace App\Http\Controllers;

use App\Jobs\SyncProductsJob;
use App\Models\Product;
use App\Models\Shop;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $shop = Shop::where('domain', session('shop'))->first();
        $products = Product::where('shop_id', optional($shop)->id)->latest()->paginate(20);
        return view('products.index', compact('products'));
    }

    public function sync(Request $request)
    {
        $shop = Shop::where('domain', session('shop'))->firstOrFail();
        SyncProductsJob::dispatch($shop->id);
        return back()->with('status', 'Sync started, refresh in a moment.');
    }
}
