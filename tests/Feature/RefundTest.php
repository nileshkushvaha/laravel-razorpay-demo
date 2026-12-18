<?php

use App\Enums\PaymentStatus;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('refunds a paid payment in full', function () {
    Http::fake(['api.razorpay.com/v1/payments/pay_1/refund' => Http::response(['status' => 'processed'])]);
    $payment = paidPayment();

    $this->artisan('payments:refund', ['payment' => $payment->id])->assertSuccessful();

    expect($payment->refresh()->status)->toBe(PaymentStatus::Refunded);
    Http::assertSent(fn (Request $request) => $request['amount'] === 49900
        && $request->hasHeader('X-Refund-Idempotency', $payment->id));
});

it('waits for the webhook when the refund is pending', function () {
    Http::fake(['*' => Http::response(['status' => 'pending'])]);
    $payment = paidPayment();

    $this->artisan('payments:refund', ['payment' => $payment->id])->assertSuccessful();

    expect($payment->refresh()->status)->toBe(PaymentStatus::Paid);
});

it('reports a refund that Razorpay refuses', function () {
    Http::fake(['*' => Http::response(['error' => ['description' => 'Already refunded']], 400)]);
    $payment = paidPayment();

    $this->artisan('payments:refund', ['payment' => $payment->id])
        ->expectsOutputToContain('Already refunded')
        ->assertFailed();

    expect($payment->refresh()->status)->toBe(PaymentStatus::Paid);
});

it('does not call Razorpay for a payment that is not paid', function () {
    Http::fake();

    $this->artisan('payments:refund', ['payment' => pendingPayment()->id])->assertFailed();

    Http::assertNothingSent();
});
