<?php

use App\Enums\PaymentStatus;
use Illuminate\Testing\TestResponse;

function sendWebhook(string $event, array $entity = [], ?string $signature = null): TestResponse
{
    $entity += ['id' => 'pay_1', 'order_id' => 'order_1', 'captured' => true, 'amount_refunded' => 0];
    $body = json_encode(['event' => $event, 'payload' => ['payment' => ['entity' => $entity]]]);

    return test()->call('POST', '/webhooks/razorpay', server: [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_RAZORPAY_SIGNATURE' => $signature ?? hash_hmac('sha256', $body, 'test-webhook-secret'),
    ], content: $body);
}

it('marks the payment as paid, also when the event is sent twice', function () {
    $payment = pendingPayment();

    sendWebhook('payment.captured')->assertNoContent();
    sendWebhook('payment.captured')->assertNoContent();

    expect($payment->refresh())
        ->status->toBe(PaymentStatus::Paid)
        ->razorpay_payment_id->toBe('pay_1');
});

it('rejects a wrong or missing signature', function (string $signature) {
    $payment = pendingPayment();

    sendWebhook('payment.captured', signature: $signature)->assertBadRequest();

    expect($payment->refresh()->status)->toBe(PaymentStatus::Created);
})->with(['wrong', '']);

it('never accepts a webhook while the secret is not set', function () {
    config(['services.razorpay.webhook_secret' => null]);
    $payment = pendingPayment();

    sendWebhook('payment.captured', signature: hash_hmac('sha256', 'anything', ''))->assertServerError();

    expect($payment->refresh()->status)->toBe(PaymentStatus::Created);
});

it('lets a customer succeed after a failed attempt', function () {
    $payment = pendingPayment();

    sendWebhook('payment.failed', ['id' => 'pay_0']);
    expect($payment->refresh()->status)->toBe(PaymentStatus::Failed);

    sendWebhook('payment.captured');
    expect($payment->refresh()->status)->toBe(PaymentStatus::Paid);
});

it('ignores a failed event that arrives after the payment succeeded', function () {
    $payment = paidPayment();

    sendWebhook('payment.failed', ['id' => 'pay_0']);

    expect($payment->refresh()->status)->toBe(PaymentStatus::Paid);
});

it('marks a full refund and keeps it when the captured event arrives late', function () {
    $payment = pendingPayment();

    sendWebhook('refund.processed', ['amount_refunded' => 49900]);
    sendWebhook('payment.captured');

    expect($payment->refresh()->status)->toBe(PaymentStatus::Refunded);
});

it('does not treat partial or automatic refunds as a full refund', function (array $entity) {
    $payment = paidPayment();

    sendWebhook('refund.processed', $entity)->assertNoContent();

    expect($payment->refresh()->status)->toBe(PaymentStatus::Paid);
})->with([
    'partial' => [['amount_refunded' => 100]],
    'never captured' => [['amount_refunded' => 49900, 'captured' => false]],
]);

it('accepts events for unknown orders and unused events', function (string $event, array $entity) {
    sendWebhook($event, $entity)->assertNoContent();
})->with([
    ['payment.captured', ['order_id' => 'order_unknown']],
    ['payment.captured', ['order_id' => null]],
    ['settlement.processed', []],
]);
