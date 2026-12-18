<?php

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function checkoutResponse(string $paymentId = 'pay_1', string $orderId = 'order_1'): array
{
    return [
        'razorpay_payment_id' => $paymentId,
        'razorpay_signature' => hash_hmac('sha256', "{$orderId}|{$paymentId}", 'test-key-secret'),
    ];
}

it('creates an order with the server price, whatever the browser sends', function () {
    Http::fake(['api.razorpay.com/v1/orders' => Http::response(['id' => 'order_1'])]);

    $this->post('/payments', ['amount' => 100])
        ->assertRedirect(route('payments.show', Payment::sole()));

    Http::assertSent(fn (Request $request) => $request['amount'] === 49900 && $request['currency'] === 'INR');
});

it('saves nothing when Razorpay rejects the order', function () {
    Http::fake(['*' => Http::response(['error' => ['description' => 'Authentication failed']], 401)]);

    $this->from('/')->post('/payments')->assertRedirect('/')->assertSessionHasErrors();

    expect(Payment::count())->toBe(0);
});

it('refuses to run with a live key', function () {
    config(['services.razorpay.key' => 'rzp_live_key']);

    $this->withoutExceptionHandling()->post('/payments');
})->throws(RuntimeException::class, 'only accepts Razorpay test keys');

it('marks a captured payment as paid', function () {
    Http::fake(['api.razorpay.com/v1/payments/pay_1' => Http::response(['status' => 'captured'])]);
    $payment = pendingPayment();

    $this->post(route('payments.verify', $payment), checkoutResponse())
        ->assertRedirect(route('payments.show', $payment));

    expect($payment->refresh())
        ->status->toBe(PaymentStatus::Paid)
        ->razorpay_payment_id->toBe('pay_1');
});

it('waits for the webhook when the payment is not captured yet', function () {
    Http::fake(['*' => Http::response(['status' => 'authorized'])]);
    $payment = pendingPayment();

    $this->post(route('payments.verify', $payment), checkoutResponse())->assertRedirect();

    expect($payment->refresh()->status)->toBe(PaymentStatus::Created);
});

it('waits for the webhook when Razorpay cannot be reached', function () {
    Http::fake(['*' => Http::failedConnection()]);
    $payment = pendingPayment();

    $this->post(route('payments.verify', $payment), checkoutResponse())->assertRedirect();

    expect($payment->refresh()->status)->toBe(PaymentStatus::Created);
});

it('rejects a wrong signature or one made for another order', function (array $response) {
    $payment = pendingPayment();

    $this->post(route('payments.verify', $payment), $response)->assertBadRequest();

    expect($payment->refresh()->status)->toBe(PaymentStatus::Created);
})->with([
    'wrong signature' => [['razorpay_payment_id' => 'pay_1', 'razorpay_signature' => 'wrong']],
    'another order' => [fn () => checkoutResponse(orderId: 'order_2')],
]);

it('shows the pay button only while a payment is open', function () {
    $payment = pendingPayment();
    $this->get(route('payments.show', $payment))->assertOk()->assertSee('Pay now')->assertDontSee('test-key-secret');

    $payment->markPaid('pay_1');
    $this->get(route('payments.show', $payment))->assertOk()->assertDontSee('Pay now');
});

it('asks for test keys instead of failing later', function () {
    $this->get('/')->assertOk()->assertSee('Continue to payment');

    config(['services.razorpay.key' => null]);
    $this->get('/')->assertOk()->assertSee('Add your Razorpay test keys')->assertDontSee('Continue to payment');
});

it('shows the refund command only for a paid payment', function () {
    $payment = pendingPayment();
    $command = "payments:refund {$payment->id}";
    $this->get(route('payments.show', $payment))->assertDontSee($command);

    $payment->markPaid('pay_1');
    $this->get(route('payments.show', $payment))->assertSee($command)->assertSee('Payment captured');

    $payment->markRefunded('pay_1');
    $this->get(route('payments.show', $payment))->assertDontSee($command)->assertSee('Money sent back');
});
