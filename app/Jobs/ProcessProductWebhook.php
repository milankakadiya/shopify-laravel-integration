<?php

namespace App\Jobs;

use App\Models\Product;
use App\Models\Shop;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class ProcessProductWebhook implements ShouldQueue
{
    use Dispatchable, Queueable;

    public function __construct(public int $shopId, public ?string $topic, public array $payload) {}

    public function handle()
    {
        $shop = Shop::findOrFail($this->shopId);

        // payload contains product object for products/create|update
        $p = $this->payload;

        if (isset($p['id'])) {
            $gid = "gid://shopify/Product/{$p['id']}";
            Product::updateOrCreate(
                ['shop_id' => $shop->id, 'shopify_id' => $gid],
                [
                    'title'  => $p['title'] ?? '',
                    'handle' => $p['handle'] ?? null,
                    'status' => $p['status'] ?? null,
                    'vendor' => $p['vendor'] ?? null,
                ]
            );
        }
    }
}
