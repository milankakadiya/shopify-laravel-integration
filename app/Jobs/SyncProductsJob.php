<?php

namespace App\Jobs;

use App\Models\Product;
use App\Models\Shop;
use App\Services\ShopifyService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class SyncProductsJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    public function __construct(public int $shopId) {}

    public function handle(ShopifyService $svc)
    {
        $shop = Shop::findOrFail($this->shopId);
        $client = $svc->graphqlClient($shop);

        // Simple cursor-based pagination pattern (GraphQL Admin API)
        // See Shopify pagination docs
        $cursor = null;
        do {
            $query = <<<GQL
            query(\$cursor: String) {
              products(first: 50, after: \$cursor) {
                edges {
                  cursor
                  node {
                    id
                    title
                    handle
                    status
                    vendor
                  }
                }
                pageInfo { hasNextPage }
              }
            }
            GQL;

            $resp = $client->query($query, ['cursor' => $cursor]);
            $edges = data_get($resp, 'body.data.products.edges', []);

            foreach ($edges as $edge) {
                $p = $edge['node'];
                Product::updateOrCreate(
                    ['shop_id' => $shop->id, 'shopify_id' => $p['id']],
                    [
                        'title'  => $p['title'],
                        'handle' => $p['handle'] ?? null,
                        'status' => $p['status'] ?? null,
                        'vendor' => $p['vendor'] ?? null,
                    ]
                );
                $cursor = $edge['cursor'];
            }
            $hasNext = data_get($resp, 'body.data.products.pageInfo.hasNextPage', false);
        } while ($hasNext);
    }
}
