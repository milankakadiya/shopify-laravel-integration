# Shopify + Laravel Demo

A minimal, production-minded Laravel app that demonstrates a clean **Shopify Admin API integration**. It includes:

- OAuth (offline access) install flow
- Encrypted per-shop token storage
- GraphQL product sync job
- Secure webhook endpoint (HMAC verification + idempotency)
- Simple UI to list products
- Queues + a basic test

---

## Table of Contents
- [Requirements](#requirements)
- [Tech Stack](#tech-stack)
- [Environment Variables](#environment-variables)
- [Setup & Installation](#setup--installation)
- [Run the App](#run-the-app)
- [Configure Shopify App](#configure-shopify-app)
- [Using the App](#using-the-app)
- [Queues & Webhooks](#queues--webhooks)
- [Testing](#testing)
- [Troubleshooting](#troubleshooting)
- [Security & Best Practices](#security--best-practices)

---

## Requirements

- **PHP** 8.2+
- **Composer** 2.x
- **Database**: MySQL 8+ (or MariaDB 10.6+). Postgres/SQLite also fine.
- **Node.js** 18+ & **npm** (for Vite build; optional for this demo UI)
- **Ngrok** (or Cloudflare Tunnel) to expose HTTPS callbacks during local dev
- **Shopify Partner account** + a **Development store**
- Open firewall to allow Shopify → your machine via the tunnel

---

## Tech Stack

- **Framework:** Laravel 10/11
- **Shopify SDK:** `shopify/shopify-api` (REST + GraphQL)
- **Queue:** Database queue (can swap to Redis/SQS)
- **View:** Blade (simple table)
- **Testing:** PHPUnit / Pest (example PHPUnit test included)

---

## Environment Variables

Create `.env` from example and set the following:

```dotenv
APP_NAME="Shopify Demo"
APP_ENV=local
APP_KEY=base64:generated_by_artisan
APP_DEBUG=true
APP_URL="https://<your-ngrok-subdomain>.ngrok-free.app"

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=shopify_demo
DB_USERNAME=root
DB_PASSWORD=secret

# Queue & Session
QUEUE_CONNECTION=database
SESSION_DRIVER=database

# Shopify App config
SHOPIFY_API_KEY="your_app_client_id"
SHOPIFY_API_SECRET="your_app_client_secret"
SHOPIFY_SCOPES="read_products,write_products"
SHOPIFY_API_VERSION="2025-07"
```

> **Pin** the API version; adjust scopes minimally for your needs.

---

## Setup & Installation

```bash
# 1) Install dependencies
composer install
npm install && npm run build   # optional for this minimal UI

# 2) Create env & app key
cp .env.example .env
php artisan key:generate

# 3) Prepare DB and queues
php artisan migrate
php artisan queue:table   # if not already created
php artisan migrate       # run again if needed for queue tables

# 4) Cache/clear config
php artisan config:clear && php artisan config:cache
```

---

## Run the App

```bash
# Start the Laravel server
php artisan serve
# -> Usually http://127.0.0.1:8000

# Start the queue worker in a second terminal
php artisan queue:work

# Start ngrok (or Cloudflare Tunnel)
ngrok http 8000
# Copy the HTTPS URL (e.g., https://abcd-xx-xx.ngrok-free.app)
```

Update `.env` `APP_URL` with the **HTTPS tunnel URL**, then:

```bash
php artisan config:clear && php artisan config:cache
```

---

## Configure Shopify App

In **Shopify Partner Dashboard → Apps → (Your Custom App)**:

- **App URL**: `https://<your-ngrok-domain>/shopify/install`
- **Allowed redirection URL(s)**:
  `https://<your-ngrok-domain>/shopify/auth/callback`

Make sure your **dev store** is available to install the app.

---

## Using the App

1) **Open install URL**
   Visit in a browser (replace with your store domain):
   ```
   https://<ngrok-domain>/shopify/install?shop=<yourstore>.myshopify.com
   ```
   Approve permissions. The app exchanges the authorization code for an **offline access token** and stores it **encrypted** per shop.

2) **Home page**
   - `/` → public welcome page (or your custom dashboard)

3) **Products page (protected)**
   - `/products` → lists locally cached products for the installed shop
   - Click **“Sync Products”** to dispatch `SyncProductsJob`
   - The job uses **GraphQL** with cursor pagination to fetch titles/handles/vendor/status and upserts into `products` table

4) **Webhooks**
   - Endpoint: `POST /api/shopify/webhooks`
   - Secured by `VerifyShopifyWebhook` middleware (HMAC over raw body)
   - Webhook topics auto-registered on install:
     - `products/create`
     - `products/update`
   - Webhooks are **idempotent** via `X-Shopify-Event-Id` stored in `webhook_receipts`

---

## Queues & Webhooks

- **Why queues?** Keep the webhook response fast and resilient.
- **Start worker:** `php artisan queue:work`
- **Storage:** This demo uses **database** queue; you can switch to Redis/SQS by updating `.env` and installing the driver.

**Manual webhook test (local, without Shopify):**
```bash
# Replace SECRET with SHOPIFY_API_SECRET and BODY with JSON payload
BODY='{"id":123,"title":"Test Product","vendor":"Demo","status":"active"}'
SIG=$(printf "$BODY" | openssl dgst -sha256 -hmac "$SHOPIFY_API_SECRET" -binary | openssl base64)

curl -X POST "http://127.0.0.1:8000/api/shopify/webhooks" \
  -H "Content-Type: application/json" \
  -H "X-Shopify-Hmac-Sha256: $SIG" \
  -H "X-Shopify-Topic: products/create" \
  -H "X-Shopify-Shop-Domain: <yourstore>.myshopify.com" \
  -H "X-Shopify-Event-Id: test-event-1" \
  -d "$BODY"
```
You should get `200 ok`, and a product row will be created/updated.

---

## Testing

```bash
php artisan test
# or ./vendor/bin/phpunit
```

Included example: `tests/Feature/ShopifyWebhookTest.php` ensures invalid HMAC is rejected.

---

## Troubleshooting

- **404 at /**
  If you protected `/` with `EnsureShopInstalled`, you must install first:
  `/shopify/install?shop=<yourstore>.myshopify.com`
  Otherwise, make `/` public and protect only `/products`.

- **404 / routes not loading**
  - Run `php artisan route:list` and ensure `GET /` exists.
  - On Laravel 11, check `bootstrap/app.php` includes:
    ```php
    ->withRouting(
      web: __DIR__.'/../routes/web.php',
      api: __DIR__.'/../routes/api.php',
      commands: __DIR__.'/../routes/console.php',
      health: '/up',
    );
    ```
  - Clear caches: `php artisan optimize:clear`

- **Webhook HMAC invalid**
  - Must compute HMAC over the **raw request body** with `SHOPIFY_API_SECRET` and compare to header `X-Shopify-Hmac-Sha256` (base64).
  - Ensure no middleware mutates JSON before verification.

- **CSRF/state mismatch on OAuth**
  - Ensure you persist `state` in session before redirecting to Shopify and verify it on callback.
  - For local dev, same domain/HTTPS (ngrok URL) is required.

- **Token errors**
  - Confirm you’re using **offline** access (sufficient for webhooks/background jobs).
  - Tokens are stored encrypted; check `shops` table has a row for your domain.

- **Queue not processing**
  - Run `php artisan queue:work` and watch logs.
  - Database queue requires the queue tables; ensure `php artisan queue:table && php artisan migrate` ran.

---

## Security & Best Practices

- **Pin Admin API version** (e.g., `2025-07`)
- **Least privilege scopes** (start with `read_products`)
- **Encrypt tokens** (Laravel `Crypt`)
- **HMAC verification**:
  - OAuth callback `hmac`: **hex** over sorted query params
  - Webhook `X-Shopify-Hmac-Sha256`: **base64** over raw body
- **Idempotency**: Store `X-Shopify-Event-Id`
- **Rate limiting**: Prefer GraphQL; paginate with cursors
- **Secrets**: Never commit `.env` or tokens to VCS