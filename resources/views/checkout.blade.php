<x-layout title="Checkout">
    <p class="shop">{{ config('app.name') }}</p>
    <h1>Demo product</h1>
    <p class="total"><span>Total</span> <strong>₹{{ number_format($amount / 100, 2) }}</strong></p>

    @if ($errors->any())
        <p class="error" role="alert">{{ $errors->first() }}</p>
    @endif

    @if ($ready)
        <form method="post" action="{{ route('payments.store') }}">
            @csrf
            <button>Continue to payment</button>
        </form>
    @else
        <p class="error">Add your Razorpay test keys to <strong>.env</strong> first. The README shows how.</p>
    @endif

    <small>Test mode. No real money moves.</small>
</x-layout>
