<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class Razorpay
{
    public function hasTestKey(): bool
    {
        return str_starts_with((string) config('services.razorpay.key'), 'rzp_test_');
    }

    /** @return array<string, mixed> */
    public function createOrder(int $amount, string $currency): array
    {
        return $this->http()->post('orders', compact('amount', 'currency'))->throw()->json();
    }

    /** @return array<string, mixed> */
    public function payment(string $paymentId): array
    {
        return $this->http()->get("payments/{$paymentId}")->throw()->json();
    }

    /**
     * Refunds the full amount. The idempotency key makes a repeated call safe.
     *
     * @return array<string, mixed>
     */
    public function refund(string $paymentId, int $amount, string $idempotencyKey): array
    {
        return $this->http()
            ->withHeader('X-Refund-Idempotency', $idempotencyKey)
            ->post("payments/{$paymentId}/refund", compact('amount'))
            ->throw()
            ->json();
    }

    public function validCheckoutSignature(string $orderId, string $paymentId, string $signature): bool
    {
        return $this->matches("{$orderId}|{$paymentId}", config('services.razorpay.secret'), $signature);
    }

    /** $body must be the raw request body: decoding and encoding it again changes the signature. */
    public function validWebhookSignature(string $body, string $signature): bool
    {
        return $this->matches($body, config('services.razorpay.webhook_secret'), $signature);
    }

    private function matches(string $message, ?string $secret, string $signature): bool
    {
        // Without this check an unset secret would accept signatures made with an empty key.
        if (blank($secret)) {
            throw new RuntimeException('A Razorpay secret is missing from .env.');
        }

        return hash_equals(hash_hmac('sha256', $message, $secret), $signature);
    }

    private function http(): PendingRequest
    {
        if (! $this->hasTestKey()) {
            throw new RuntimeException('This demo only accepts Razorpay test keys (rzp_test_...).');
        }

        return Http::baseUrl('https://api.razorpay.com/v1')
            ->withBasicAuth((string) config('services.razorpay.key'), (string) config('services.razorpay.secret'))
            ->acceptJson()
            ->timeout(15);
    }
}
