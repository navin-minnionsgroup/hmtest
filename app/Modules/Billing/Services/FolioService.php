<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\FinancialTransaction;
use App\Modules\Billing\Models\Folio;
use App\Modules\Billing\Models\FolioItem;
use App\Modules\Properties\Models\HotelProperty;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FolioService
{
    public function __construct(private TaxCalculationService $tax) {}

    /**
     * Add a charge. $unitTaxable is the pre-tax unit amount; GST is computed
     * from configured tax_rules and embedded in the line total.
     */
    public function addCharge(Folio $folio, string $type, string $description, float $quantity, float $unitTaxable, string $appliesTo = 'room', ?int $userId = null, ?string $sourceType = null, ?int $sourceId = null): FolioItem
    {
        return DB::transaction(function () use ($folio, $type, $description, $quantity, $unitTaxable, $appliesTo, $userId, $sourceType, $sourceId) {
            $folio = Folio::withoutGlobalScopes()->whereKey($folio->id)->lockForUpdate()->firstOrFail();
            $this->assertOpen($folio);
            $taxable = round($quantity * $unitTaxable, 2);
            [$taxAmount] = $this->taxForFolio($folio, $taxable, $appliesTo);
            $amount = round($taxable + $taxAmount, 2);

            $item = FolioItem::withoutGlobalScopes()->create([
                'tenant_id' => $folio->tenant_id, 'property_id' => $folio->property_id, 'folio_id' => $folio->id,
                'item_type' => $type, 'description' => $description, 'quantity' => $quantity,
                'unit_amount' => $unitTaxable, 'amount' => $amount, 'tax_amount' => $taxAmount,
                'source_type' => $sourceType, 'source_id' => $sourceId, 'created_by' => $userId,
            ]);
            $this->ledger($folio, 'charge', $amount, $item, $userId);
            $folio->recalculateBalance();

            return $item;
        });
    }

    /**
     * Add a charge whose total (incl. tax) is already known — used for the
     * reservation room charge priced by ReservationService.
     */
    public function addPrecomputedCharge(Folio $folio, string $type, string $description, float $quantity, float $unitAmount, float $totalAmount, float $taxAmount, ?int $userId = null): FolioItem
    {
        return DB::transaction(function () use ($folio, $type, $description, $quantity, $unitAmount, $totalAmount, $taxAmount, $userId) {
            $item = FolioItem::withoutGlobalScopes()->create([
                'tenant_id' => $folio->tenant_id, 'property_id' => $folio->property_id, 'folio_id' => $folio->id,
                'item_type' => $type, 'description' => $description, 'quantity' => $quantity,
                'unit_amount' => $unitAmount, 'amount' => $totalAmount, 'tax_amount' => $taxAmount, 'created_by' => $userId,
            ]);
            $this->ledger($folio, 'charge', $totalAmount, $item, $userId);
            $folio->recalculateBalance();

            return $item;
        });
    }

    /** Adjust an existing charge to a new precomputed total; writes an adjustment ledger entry for the delta. */
    public function adjustCharge(FolioItem $item, float $newTotalAmount, float $newTaxAmount, ?int $userId = null): FolioItem
    {
        return DB::transaction(function () use ($item, $newTotalAmount, $newTaxAmount, $userId) {
            $delta = round($newTotalAmount - (float) $item->amount, 2);
            $item->update(['amount' => $newTotalAmount, 'tax_amount' => $newTaxAmount]);
            if (abs($delta) > 0.009) {
                $this->ledger($item->folio, 'adjustment', $delta, $item, $userId);
            }
            $item->folio->recalculateBalance();

            return $item->fresh();
        });
    }

    public function recordPayment(Folio $folio, float $amount, string $method, ?string $reference, ?int $userId, ?int $invoiceId = null): \App\Modules\Billing\Models\Payment
    {
        return app(PaymentService::class)->record($folio, $amount, $method, $reference, $userId, $invoiceId);
    }

    public function closeFolio(Folio $folio): Folio
    {
        $folio->refresh();
        if (abs((float) $folio->balance_amount) > 0.009) {
            throw ValidationException::withMessages(['balance' => 'Folio has an outstanding balance and cannot be closed.']);
        }
        $folio->update(['status' => 'closed']);

        return $folio;
    }

    public function ledger(Folio $folio, string $type, float $signedAmount, ?FolioItem $item = null, ?int $userId = null, ?int $paymentId = null, ?int $refundId = null, ?int $invoiceId = null, ?string $method = null, ?string $reference = null, ?int $reversesId = null): FinancialTransaction
    {
        // Number lock: generate inside caller's transaction.
        $number = 'TXN-'.now()->format('Ymd').'-'.str_pad((string) (FinancialTransaction::withoutGlobalScopes()->count() + 1), 6, '0', STR_PAD_LEFT);

        return FinancialTransaction::withoutGlobalScopes()->create([
            'tenant_id' => $folio->tenant_id, 'property_id' => $folio->property_id,
            'transaction_number' => $number, 'folio_id' => $folio->id, 'invoice_id' => $invoiceId,
            'payment_id' => $paymentId, 'folio_item_id' => $item?->id, 'refund_id' => $refundId,
            'reverses_transaction_id' => $reversesId, 'transaction_type' => $type,
            'amount' => $signedAmount, 'payment_method' => $method, 'reference' => $reference,
            'transaction_date' => now(), 'created_by' => $userId,
        ]);
    }

    /** Keep the linked reservation's payment snapshot in sync after payments/refunds. */
    public function syncReservationPayment(\App\Modules\Reservations\Models\Reservation $reservation): void
    {
        $paid = (float) \App\Modules\Billing\Models\Payment::withoutGlobalScopes()
            ->where('reservation_id', $reservation->id)->where('status', 'success')->sum('amount');
        $refunded = (float) \App\Modules\Billing\Models\Refund::withoutGlobalScopes()
            ->whereIn('payment_id', \App\Modules\Billing\Models\Payment::withoutGlobalScopes()->where('reservation_id', $reservation->id)->pluck('id'))
            ->where('status', 'completed')->sum('amount');
        $net = round($paid - $refunded, 2);
        $total = (float) $reservation->total_amount;
        $reservation->update([
            'advance_payment' => $net,
            'balance_amount' => round($total - $net, 2),
            'payment_status' => $net <= 0 ? 'unpaid' : ($net >= $total ? 'paid' : 'partial'),
        ]);
    }

    private function assertOpen(Folio $folio): void
    {
        if ($folio->status === 'closed') {
            throw ValidationException::withMessages(['folio' => 'This folio is closed and cannot accept new charges.']);
        }
    }

    /** @return array{0: float, 1: bool} [tax amount, inter-state] */
    private function taxForFolio(Folio $folio, float $taxable, string $appliesTo): array
    {
        $property = HotelProperty::withoutGlobalScopes()->find($folio->property_id);
        $guest = $folio->guest_id ? \App\Modules\Guests\Models\Guest::withoutGlobalScopes()->find($folio->guest_id) : null;
        if (! $guest && $folio->reservation_id) {
            $guest = \App\Modules\Reservations\Models\Reservation::withoutGlobalScopes()->find($folio->reservation_id)?->guest;
        }
        $interState = TaxCalculationService::isInterState($property?->state, $guest?->state);
        $calc = $this->tax->calculateLine($folio->property_id, $taxable, now(), $interState, $appliesTo);

        return [$calc['total_tax'] ?? 0.0, $interState];
    }
}
