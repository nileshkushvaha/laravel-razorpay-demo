<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasUlids;

    protected $fillable = ['razorpay_order_id', 'amount', 'currency'];

    protected $attributes = ['status' => 'created'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'status' => PaymentStatus::class];
    }

    /** A failed attempt can still be followed by a successful one on the same order. */
    public function markPaid(string $razorpayPaymentId): void
    {
        $this->moveTo(PaymentStatus::Paid, [PaymentStatus::Created, PaymentStatus::Failed], ['razorpay_payment_id' => $razorpayPaymentId]);
    }

    public function markFailed(): void
    {
        $this->moveTo(PaymentStatus::Failed, [PaymentStatus::Created]);
    }

    /** Also reachable before "paid": Razorpay does not promise the order of its events. */
    public function markRefunded(string $razorpayPaymentId): void
    {
        $this->moveTo(PaymentStatus::Refunded, [PaymentStatus::Created, PaymentStatus::Failed, PaymentStatus::Paid], ['razorpay_payment_id' => $razorpayPaymentId]);
    }

    /**
     * The status check is part of the UPDATE, so a repeated or late event changes nothing,
     * even when the browser and the webhook arrive at the same moment.
     *
     * @param  list<PaymentStatus>  $from
     * @param  array<string, string>  $extra
     */
    private function moveTo(PaymentStatus $status, array $from, array $extra = []): void
    {
        static::whereKey($this->getKey())
            ->whereIn('status', $from)
            ->update(['status' => $status, ...$extra]);

        $this->refresh();
    }
}
