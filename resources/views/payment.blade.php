@use('App\Enums\PaymentStatus')
@php
    $paid = in_array($payment->status, [PaymentStatus::Paid, PaymentStatus::Refunded], true);
@endphp
<x-layout :title="$payment->status->label()">
    <p class="shop">{{ config('app.name') }}</p>
    @if ($paid)
        <h1 class="stamp {{ $payment->status->value }}">{{ $payment->status->label() }}</h1>
    @else
        <h1>{{ $payment->status->label() }}</h1>
    @endif
    <p class="total"><span>Total</span> <strong>₹{{ number_format($payment->amount / 100, 2) }}</strong></p>

    <ol>
        <li class="done">Order created</li>
        <li @class(['done' => $paid])>{{ $paid ? 'Payment captured' : 'Payment not confirmed yet' }}</li>
        @if ($payment->status === PaymentStatus::Refunded)
            <li class="done">Money sent back</li>
        @endif
    </ol>

    <dl>
        <div><dt>Payment id</dt><dd>{{ $payment->id }}</dd></div>
        <div><dt>Razorpay order</dt><dd>{{ $payment->razorpay_order_id }}</dd></div>
        @if ($payment->razorpay_payment_id)
            <div><dt>Razorpay payment</dt><dd>{{ $payment->razorpay_payment_id }}</dd></div>
        @endif
    </dl>

    @if (! $paid)
        <p class="error" id="error" role="alert"></p>
        <button type="button" id="pay">Pay now</button>
        <form method="post" action="{{ route('payments.verify', $payment) }}" id="verify" hidden>
            @csrf
            <input type="hidden" name="razorpay_payment_id">
            <input type="hidden" name="razorpay_signature">
        </form>

        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
        <script>
            const form = document.getElementById('verify');
            const error = document.getElementById('error');
            document.getElementById('pay').addEventListener('click', () => {
                if (! window.Razorpay) {
                    error.textContent = 'Razorpay could not be loaded. Check your connection and reload the page.';
                    return;
                }
                const checkout = new Razorpay({
                    key: @js(config('services.razorpay.key')),
                    order_id: @js($payment->razorpay_order_id),
                    name: @js(config('app.name')),
                    handler(response) {
                        form.razorpay_payment_id.value = response.razorpay_payment_id;
                        form.razorpay_signature.value = response.razorpay_signature;
                        form.submit();
                    },
                });
                checkout.on('payment.failed', (response) => {
                    error.textContent = response.error.description;
                });
                checkout.open();
            });
        </script>
    @else
        @if ($payment->status === PaymentStatus::Paid)
            <div>
                <small>To refund it, run:</small>
                <code>php artisan payments:refund {{ $payment->id }}</code>
            </div>
        @endif
        <p><a href="{{ route('checkout') }}">Start another payment</a></p>
    @endif
</x-layout>
