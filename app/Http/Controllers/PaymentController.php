<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\Razorpay;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    /** The price lives on the server. Never take an amount from the browser. */
    private const AMOUNT = 49900;

    private const CURRENCY = 'INR';

    public function create(Razorpay $razorpay): View
    {
        return view('checkout', ['amount' => self::AMOUNT, 'ready' => $razorpay->hasTestKey()]);
    }

    public function store(Razorpay $razorpay): RedirectResponse
    {
        try {
            $order = $razorpay->createOrder(self::AMOUNT, self::CURRENCY);
        } catch (ConnectionException|RequestException $e) {
            report($e);

            return back()->withErrors('The payment could not be started. Check your Razorpay test keys and try again.');
        }

        $payment = Payment::create([
            'razorpay_order_id' => $order['id'],
            'amount' => self::AMOUNT,
            'currency' => self::CURRENCY,
        ]);

        return redirect()->route('payments.show', $payment);
    }

    public function show(Payment $payment): View
    {
        return view('payment', ['payment' => $payment]);
    }

    /** Called by the browser after checkout. The webhook confirms the same payment if this never runs. */
    public function verify(Request $request, Payment $payment, Razorpay $razorpay): RedirectResponse
    {
        $data = $request->validate([
            'razorpay_payment_id' => ['required', 'string', 'regex:/^pay_[A-Za-z0-9]+$/'],
            'razorpay_signature' => ['required', 'string'],
        ]);

        // Use the order id we stored, not the one the browser sends.
        abort_unless(
            $razorpay->validCheckoutSignature($payment->razorpay_order_id, $data['razorpay_payment_id'], $data['razorpay_signature']),
            400,
            'Invalid payment signature.',
        );

        try {
            // A valid signature means "authorised". The money is ours only once it is captured.
            if ($razorpay->payment($data['razorpay_payment_id'])['status'] === 'captured') {
                $payment->markPaid($data['razorpay_payment_id']);
            }
        } catch (ConnectionException|RequestException $e) {
            report($e); // The webhook will confirm it.
        }

        return redirect()->route('payments.show', $payment);
    }
}
