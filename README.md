# Laravel Razorpay demo

A small Laravel app that takes a Razorpay **test** payment from start to finish. **A payment is marked paid only when Razorpay has really captured the money, and only once.**

![Laravel 13](https://img.shields.io/badge/Laravel-13-16213c) ![PHP 8.3 or newer](https://img.shields.io/badge/PHP-8.3%2B-16213c) ![Pest 4](https://img.shields.io/badge/Pest-4-16213c) [![27 tests](https://img.shields.io/github/actions/workflow/status/nileshkushvaha/laravel-razorpay-demo/tests.yml?branch=main&label=27%20tests)](https://github.com/nileshkushvaha/laravel-razorpay-demo/actions/workflows/tests.yml) [![MIT licence](https://img.shields.io/badge/licence-MIT-1f46c8)](LICENSE)

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/dark.png">
  <img src="docs/light.png" alt="Three till receipts: the checkout, a payment that waits for confirmation, and a payment stamped as paid with its refund command.">
</picture>

<sub>The screenshots use sample data.</sub>

- **Complete:** order, checkout, signature check, webhook and refund
- **Safe to repeat:** the same webhook twice, or in the wrong order, changes nothing
- **No SDK:** the whole API client is one short class, [`app/Services/Razorpay.php`](app/Services/Razorpay.php)
- **Test mode only:** it refuses live keys, so no real money can move

## How a payment moves

```mermaid
flowchart TD
    A[Order created] -->|Customer pays| B{Signature valid?}
    B -->|No| C[Refused]
    B -->|Yes| D{Money captured?}
    D -->|Yes| E[Paid]
    D -->|Not yet| F[Waiting for the webhook]
    F -->|payment.captured| E
    E -->|Full refund| G[Refunded]
```

The webhook also covers the customer who closes the browser right after paying.

## Where each step is

| Step | Where | What to notice |
| --- | --- | --- |
| Create an order | [`PaymentController@store`](app/Http/Controllers/PaymentController.php) | The price comes from the server, never from the browser |
| Verify the payment | [`PaymentController@verify`](app/Http/Controllers/PaymentController.php) | Checks the signature against the stored order id, then asks Razorpay if the money was captured |
| Handle webhooks | [`RazorpayWebhookController`](app/Http/Controllers/RazorpayWebhookController.php) | Checks the signature of the raw body; repeated and out-of-order events are safe |
| Refund | [`payments:refund`](app/Console/Commands/RefundPayment.php) | Full refund with an idempotency key |
| Change a status | [`Payment`](app/Models/Payment.php) | The status check is inside the `UPDATE`, so the browser and the webhook cannot overwrite each other |

## Setup

You need PHP 8.3 or newer with SQLite, Composer, and a free Razorpay account in test mode.

1. Install the app:

   ```bash
   git clone https://github.com/nileshkushvaha/laravel-razorpay-demo.git
   cd laravel-razorpay-demo
   composer setup
   ```

2. In the Razorpay dashboard, switch to **test mode**, create an API key, and put it in `.env`:

   ```dotenv
   RAZORPAY_KEY_ID=rzp_test_...
   RAZORPAY_KEY_SECRET=...
   ```

   The app refuses a key that does not start with `rzp_test_`.

3. Start it and open <http://localhost:8000>:

   ```bash
   composer dev
   ```

Razorpay lists [test cards for successful and failed payments](https://razorpay.com/docs/payments/payments/test-card-details/).

If a payment stays at "Waiting for confirmation", it was authorised but not captured. Turn on automatic capture in the Razorpay dashboard.

### Webhooks

Razorpay must be able to reach your machine, so you need a public HTTPS tunnel to port 8000. In the dashboard (test mode), add a webhook:

- **URL:** `https://<your-tunnel>/webhooks/razorpay`
- **Secret:** the same value as `RAZORPAY_WEBHOOK_SECRET` in `.env`
- **Events:** `payment.captured`, `payment.failed`, `refund.processed`

### Refund a payment

```bash
php artisan payments:refund <payment id>
```

The payment id is shown on the payment page. Refunds are a command and not a web page because this demo has no login.

## Tests

```bash
composer test
```

The tests never call Razorpay, so they need no account. They cover changed prices, wrong signatures, repeated and late webhooks, partial refunds and an unreachable Razorpay.

## Before you use this in production

This is a teaching example. A real shop also needs user accounts, a products and orders model, partial refunds, and a scheduled job that checks payments whose webhook never arrived.

---

Built by [Nilesh Kushvaha](https://nileshkushvaha.com), founder of [Cloudsoft Zone](https://www.cloudsoftzone.com).

**Need help with your Laravel app?** [Get a free health check](https://nileshkushvaha.com/#health-check).
