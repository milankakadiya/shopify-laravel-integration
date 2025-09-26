<?php

namespace App\Services;

use App\Models\Shop;
use Illuminate\Support\Facades\Crypt;
use Shopify\Clients\Rest;
use Shopify\Clients\Graphql;

class ShopifyService
{
    public function graphqlClient(Shop $shop): Graphql
    {
        $token = Crypt::decryptString($shop->access_token);
        return new Graphql($shop->domain, $token);
    }

    public function restClient(Shop $shop): Rest
    {
        $token = Crypt::decryptString($shop->access_token);
        return new Rest($shop->domain, $token);
    }
}
