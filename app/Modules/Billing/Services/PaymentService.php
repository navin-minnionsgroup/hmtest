<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\CashierShift;
use App\Modules\Billing\Models\Folio;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Refund;
use App\Modules\Integrations\Payments\ManualGateway;
use App\Modules\Integrations\Payments\PaymentGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(private FolioService $folios) {}

    /** Record a counter/manual payment (cash, UPI ref, card terminal…). */
    public function record(Folio $folio, float $amount, string $method, ?string $reference, ?int $userId, ?int $invoiceId = null): Payment
    {
        return DB::transaction(function () use ($folio, $amount, $method, $reference, $userId, $invoiceId) {
            $folio = Folio::withoutGlobalScopes()->whereKey($folio->id)->lockForUpdate()->firstOrFail();
            $folio->recalculateBalance();
            $balance = (float) $folio->fresh()->balance_amount;
            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Payment amount must be greater than zero.']);
            }
            if ($amount > $balance + 0.009) {
                throw ValidationException::withMessages(['amount' => 'Payment of ₹'.number_format($amount, 2).' exceeds the outstanding balance of ₹'.number_format($balance, 2).'.']);
            }
            $gateway = new ManualGateway();
            $result = $gateway->charge($amount, $reference ?? '', []);
            if (! $result['success']) {
                throw ValidationException::withMessages(['amount' => 'Payment failed: '.($result['message'] ?? 'unknown error')]);
            }

            $payment = $this->createPayment($folio, $amount, $method, $reference, $userId, $invoiceId, 'manual', 'success', null);
            $this->folios->ledger($folio, 'payment', -round($amount, 2), null, $userId, $payment->id, null, $invoiceId, $method, $reference);
            $folio->recalculateBalance();
            $this->syncReservation($folio);
            $this->notifyReceipt($folio, $amount);

            return $payment;
        });
    }

    private function notifyReceipt(Folio $folio, float $amount): void
    {
        try {
            if ($folio->reservation_id) {
                $reservation = \App\Modules\Reservations\Models\Reservation::withoutGlobalScopes()->find($folio->reservation_id);
                $reservation?->update(['balance_amount' => $reservation->fresh()->balance_amount]);
                app(\App\Modules\Notifications\Services\NotificationService::class)
                    ->notifyReservation('payment_receipt', $reservation->fresh(), ['amount' => number_format($amount, 2)]);
            }
        } catch (\Throwable) {
        }
    }

    /**
     * Start an online gateway payment. The payment stays `pending` until
     * verifyGatewayWebhook() confirms the provider callback (§16).
     */
    public function initiateGatewayPayment(Folio $folio, float $amount, PaymentGateway $gateway, ?int $userId): Payment
    {
        return DB::transaction(function () use ($folio, $amount, $gateway, $userId) {
            $folio = Folio::withoutGlobalScopes()->whereKey($folio->id)->lockForUpdate()->firstOrFail();
            $reference = 'GW-'.now()->timestamp.'-'.$folio->id;
            $result = $gateway->charge($amount, $reference, ['folio_id' => $folio->id]);
            if (! $result['success']) {
                throw ValidationException::withMessages(['amount' => 'Gateway could not initiate payment: '.($result['message'] ?? 'unknown error')]);
            }

            return $this->createPayment($folio, $amount, 'payment_gateway', $result['reference'] ?? $reference, $userId, null, $gateway->name(), 'pending', $folio->id);
        });
    }

    public function verifyGatewayWebhook(int $paymentId, PaymentGateway $gateway, array $payload, ?string $signature = null): Payment
    {
        $payment = Payment::withoutGlobalScopes()->whereKey($paymentId)->firstOrFail();
        if (! $gateway->verifyWebhook($payload, $signature)) {
            throw ValidationException::withMessages(['signature' => 'Gateway webhook verification failed.']);
        }

        return DB::transaction(function () use ($payment, $payload) {
            $payment = Payment::withoutGlobalScopes()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->status === 'success') {
                return $payment; // idempotent re-delivery
            }
            $payment->update([
                'status' => 'success',
                'gateway_txn_id' => $payload['gateway_txn_id'] ?? $payment->gateway_txn_id,
                'reference' => $payload['reference'] ?? $payment->reference,
            ]);
            $folio = $payment->folio;
            if ($folio) {
                $this->folios->ledger($folio, 'payment', -round((float) $payment->amount, 2), null, $payment->recorded_by, $payment->id, null, null, $payment->payment_method, $payment->reference);
                $folio->recalculateBalance();
                $this->syncReservation($folio);
            }

            return $payment->fresh();
        });
    }

    public function refund(Payment $payment, float $amount, string $method, ?string $reason, ?int $userId, ?int $approverId = null): Refund
    {
        return DB::transaction(function () use ($payment, $amount, $method, $reason, $userId, $approverId) {
            $payment = Payment::withoutGlobalScopes()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->status !== 'success') {
                throw ValidationException::withMessages(['payment' => 'Only successful payments can be refunded.']);
            }
            $alreadyRefunded = (float) $payment->refunds()->where('status', 'completed')->sum('amount');
            $remaining = round((float) $payment->amount - $alreadyRefunded, 2);
            if ($amount <= 0 || $amount > $remaining + 0.009) {
                throw ValidationException::withMessages(['amount' => 'Refund amount must be between ₹1 and the remaining refundable ₹'.number_format($remaining, 2).'.']);
            }

            $folio = $payment->folio;
            $refund = Refund::withoutGlobalScopes()->create([
                'tenant_id' => $payment->tenant_id, 'property_id' => $payment->property_id,
                'payment_id' => $payment->id, 'folio_id' => $payment->folio_id, 'invoice_id' => $payment->invoice_id,
                'refund_number' => 'REF-'.$payment->property_id.'-'.str_pad((string) (Refund::withoutGlobalScopes()->count() + 1), 6, '0', STR_PAD_LEFT),
                'amount' => $amount, 'refund_method' => $method, 'reason' => $reason,
                'status' => 'completed', 'approved_by' => $approverId, 'created_by' => $userId,
            ]);
            if ($folio) {
                $this->folios->ledger($folio, 'refund', round($amount, 2), null, $userId, $payment->id, $refund->id, $payment->invoice_id, $method, $refund->refund_number);
                $folio->recalculateBalance();
                $this->syncReservation($folio);
            }
            if ($amount >= $remaining) {
                $payment->update(['status' => 'refunded']);
            }

            return $refund;
        });
    }

    private function createPayment(Folio $folio, float $amount, string $method, ?string $reference, ?int $userId, ?int $invoiceId, string $gateway, string $status, ?int $gatewayTxnSeed): Payment
    {
        $shift = $userId ? CashierShift::withoutGlobalScopes()
            ->where('property_id', $folio->property_id)->where('user_id', $userId)->where('status', 'open')->first() : null;

        return Payment::withoutGlobalScopes()->create([
            'tenant_id' => $folio->tenant_id, 'property_id' => $folio->property_id,
            'reservation_id' => $folio->reservation_id, 'folio_id' => $folio->id, 'invoice_id' => $invoiceId,
            'cashier_shift_id' => $shift?->id,
            'payment_number' => 'PAY-'.$folio->property_id.'-'.str_pad((string) (Payment::withoutGlobalScopes()->count() + 1), 6, '0', STR_PAD_LEFT),
            'payment_method' => $method, 'gateway' => $gateway, 'amount' => round($amount, 2),
            'reference' => $reference, 'gateway_txn_id' => $gatewayTxnSeed ? 'GWSEED-'.$gatewayTxnSeed.'-'.now()->timestamp : null,
            'status' => $status, 'recorded_by' => $userId,
        ]);
    }

    private function syncReservation(Folio $folio): void
    {
        if ($folio->reservation_id) {
            $reservation = \App\Modules\Reservations\Models\Reservation::withoutGlobalScopes()->find($folio->reservation_id);
            if ($reservation) {
                $this->folios->syncReservationPayment($reservation);
            }
        }
    }
}
