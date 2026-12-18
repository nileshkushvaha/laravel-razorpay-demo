<?php

use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)
    ->beforeEach(fn () => Http::preventStrayRequests())
    ->in('Feature');

function pendingPayment(): Payment
{
    return Payment::create(['razorpay_order_id' => 'order_1', 'amount' => 49900, 'currency' => 'INR']);
}

function paidPayment(): Payment
{
    return tap(pendingPayment())->markPaid('pay_1');
}
