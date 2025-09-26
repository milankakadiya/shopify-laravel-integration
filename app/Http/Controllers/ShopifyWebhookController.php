<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessProductWebhook;
use App\Models\Shop;
use App\Models\WebhookReceipt;
use Illuminate\Http\Request;
use Shopify\Clients\Rest;

class ShopifyWebhookController extends Controller
{
    public function registerWebhooks(Shop $shop): void
    {
        $client = new Rest($shop->domain, decrypt($shop->access_token));
        foreach (['products/create', 'products/update'] as $topic) {
            $client->post('webhooks', [
                'webhook' => [
                    'topic'   => $topic,
                    'address' => route('api.shopify.webhooks'),
                    'format'  => 'json',
                ],
            ]);
        }
    }

    public function handle(Request $request)
    {
        $eventId = $request->header('X-Shopify-Event-Id') ?? $request->header('x-shopify-event-id');
        if ($eventId && WebhookReceipt::where('event_id', $eventId)->exists()) {
            return response('Duplicate ignored', 200);
        }
        if ($eventId) {
            WebhookReceipt::create(['event_id' => $eventId]);
        }

        $topic = $request->header('X-Shopify-Topic') ?? $request->header('x-shopify-topic');
        $shopDomain = $request->header('X-Shopify-Shop-Domain') ?? $request->header('x-shopify-shop-domain');

        $shop = Shop::where('domain', $shopDomain)->first();
        if (!$shop) return response('Unknown shop', 404);

        // push to queue (keeps webhook fast)
        ProcessProductWebhook::dispatch($shop->id, $topic, $request->json()->all());

        return response('ok', 200);
    }
}
