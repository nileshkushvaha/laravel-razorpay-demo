# Laravel Razorpay demo

A small Laravel 13 app that takes a Razorpay **test** payment from start to finish: order, checkout, signature check, webhook and refund, with Pest tests.

No Razorpay SDK is used. The whole API client is one short class: [`app/Services/Razorpay.php`](app/Services/Razorpay.php).

## What it shows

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

The tests never call Razorpay, so they need no account.

## Before you use this in production

This is a teaching example. A real shop also needs user accounts, a products and orders model, partial refunds, and a scheduled job that checks payments whose webhook never arrived.

---

Built by [Nilesh Kushvaha](https://nileshkushvaha.com), founder of [Cloudsoft Zone](https://www.cloudsoftzone.com).

**Need help with your Laravel app?** [Get a free health check](https://nileshkushvaha.com/#health-check).
