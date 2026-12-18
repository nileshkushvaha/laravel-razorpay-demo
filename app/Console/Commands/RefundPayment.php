<?php

namespace App\Console\Commands;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\Razorpay;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\RequestException;

#[Signature('payments:refund {payment : The payment id shown on its page}')]
#[Description('Refund a paid payment in full')]
class RefundPayment extends Command
{
    public function handle(Razorpay $razorpay): int
    {
        $payment = Payment::find($this->argument('payment'));

        if ($payment?->status !== PaymentStatus::Paid) {
            $this->error('No paid payment has this id.');

            return self::FAILURE;
        }

        try {
            $refund = $razorpay->refund($payment->razorpay_payment_id, $payment->amount, $payment->id);
        } catch (RequestException $e) {
            $this->error('Razorpay refused the refund: '.$e->response->json('error.description', 'unknown reason'));

            return self::FAILURE;
        }

        if ($refund['status'] === 'processed') {
            $payment->markRefunded($payment->razorpay_payment_id);
            $this->info('Refunded.');
        } elseif ($refund['status'] === 'pending') {
            $this->info('Refund accepted. The refund.processed webhook will confirm it.');
        } else {
            $this->error("The refund is {$refund['status']}.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
