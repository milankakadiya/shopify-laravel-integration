<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyShopifyWebhook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ShopifyWebhookTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_rejects_invalid_hmac()
    {
        Route::post('/t', fn() => 'ok')->middleware(VerifyShopifyWebhook::class);

        $this->withHeaders(['X-Shopify-Hmac-Sha256' => 'invalid'])
            ->postJson('/t', ['hello' => 'world'])
            ->assertStatus(401);
    }
}
