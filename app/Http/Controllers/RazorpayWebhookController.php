<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\Razorpay;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class RazorpayWebhookController extends Controller
{
    public function __invoke(Request $request, Razorpay $razorpay): Response
    {
        abort_unless(
            $razorpay->validWebhookSignature($request->getContent(), (string) $request->header('X-Razorpay-Signature')),
            400,
            'Invalid webhook signature.',
        );

        $entity = $request->json('payload.payment.entity') ?? [];
        $payment = Payment::firstWhere('razorpay_order_id', $entity['order_id'] ?? '');

        // Answer 2xx for events we do not use, or Razorpay keeps sending them.
        if ($payment) {
            match ($request->json('event')) {
                'payment.captured' => $payment->markPaid($entity['id']),
                'payment.failed' => $payment->markFailed(),
                'refund.processed' => $this->refunded($payment, $entity),
                default => null,
            };
        }

        return response()->noContent();
    }

    /** @param array<string, mixed> $entity */
    private function refunded(Payment $payment, array $entity): void
    {
        // Razorpay also refunds payments it never captured, and refunds can be partial.
        if ($entity['captured'] && $entity['amount_refunded'] >= $payment->amount) {
            $payment->markRefunded($entity['id']);
        }
    }
}
