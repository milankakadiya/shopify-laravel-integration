<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Shopify\Auth\OAuth as ShopifyOAuth;

class ShopifyOAuthController extends Controller
{
    public function install(Request $request)
    {
        $shop = $request->query('shop');
        abort_unless($shop, 422, 'Missing shop');

        // Save state for CSRF
        $state = Str::random(32);
        session(['shopify_oauth_state' => $state]);

        $scopes = config('shopify.scopes');
        $redirectUri = route('shopify.callback');

        // Begin OAuth: build install URL
        $installUrl = ShopifyOAuth::begin(
            $shop,
            config('shopify.key'),
            $redirectUri,
            $scopes,
            $state,
            isOnline: false
        );

        return redirect()->away($installUrl);
    }

    public function callback(Request $request)
    {
        $state = $request->query('state');
        abort_unless($state && $state === session('shopify_oauth_state'), 401, 'Invalid state');

        $shop = $request->query('shop');
        $code = $request->query('code');

        $tokens = ShopifyOAuth::callback(
            $shop,
            config('shopify.key'),
            config('shopify.secret'),
            $code
        );

        $shopModel = Shop::updateOrCreate(
            ['domain' => $shop],
            [
                'access_token' => Crypt::encryptString($tokens->getAccessToken()),
                'scope'        => $tokens->getScope()
            ]
        );

        app(ShopifyWebhookController::class)
            ->registerWebhooks($shopModel);

        session(['shop' => $shop]);
        return redirect('/products?shop=' . $shop);
    }
}
