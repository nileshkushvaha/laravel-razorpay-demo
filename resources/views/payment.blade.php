@use('App\Enums\PaymentStatus')
<x-layout>
    <h1>{{ $payment->status->label() }}</h1>
    <dl>
        <dt>Amount</dt><dd>{{ $payment->currency }} {{ number_format($payment->amount / 100, 2) }}</dd>
        <dt>Payment</dt><dd>{{ $payment->id }}</dd>
        <dt>Order</dt><dd>{{ $payment->razorpay_order_id }}</dd>
    </dl>

    @if (in_array($payment->status, [PaymentStatus::Created, PaymentStatus::Failed], true))
        <p class="error" id="error" role="alert"></p>
        <button type="button" id="pay">Pay now</button>
        <form method="post" action="{{ route('payments.verify', $payment) }}" id="verify">
            @csrf
            <input type="hidden" name="razorpay_payment_id">
            <input type="hidden" name="razorpay_signature">
        </form>

        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
        <script>
            const form = document.getElementById('verify');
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
                document.getElementById('error').textContent = response.error.description;
            });
            document.getElementById('pay').addEventListener('click', () => checkout.open());
        </script>
    @else
        <p><a href="{{ route('checkout') }}">Start another payment</a></p>
    @endif
</x-layout>
