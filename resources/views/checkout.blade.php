<x-layout>
    <h1>Demo product</h1>
    <p>A Razorpay test payment. No real money moves.</p>
    <p class="price">₹{{ number_format($amount / 100, 2) }}</p>

    @if ($errors->any())
        <p class="error" role="alert">{{ $errors->first() }}</p>
    @endif

    <form method="post" action="{{ route('payments.store') }}">
        @csrf
        <button>Continue to payment</button>
    </form>
</x-layout>
