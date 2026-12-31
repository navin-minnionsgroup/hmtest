<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\Folio;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\InvoiceItem;
use App\Modules\Billing\Models\Payment;
use App\Modules\Guests\Models\Guest;
use App\Modules\Properties\Models\HotelProperty;
use App\Modules\Reservations\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    public function __construct(private TaxCalculationService $tax, private FolioService $folios) {}

    /** Generate a tax invoice from a folio (§15). Folio charges are snapshotted onto invoice lines. */
    public function generateFromFolio(Folio $folio, ?int $userId): Invoice
    {
        return DB::transaction(function () use ($folio, $userId) {
            $folio = Folio::withoutGlobalScopes()->whereKey($folio->id)->lockForUpdate()->firstOrFail();
            $existing = Invoice::withoutGlobalScopes()->where('folio_id', $folio->id)->where('invoice_type', 'tax_invoice')->first();
            if ($existing) {
                throw ValidationException::withMessages(['invoice' => "Folio already has tax invoice {$existing->invoice_number}. Use a credit/debit note for adjustments."]);
            }
            $items = $folio->items()->get();
            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['invoice' => 'Folio has no charges to invoice.']);
            }
            $property = HotelProperty::withoutGlobalScopes()->whereKey($folio->property_id)->lockForUpdate()->firstOrFail();
            $guest = $this->guestForFolio($folio);
            $interState = TaxCalculationService::isInterState($property->state, $guest?->state);

            $invoice = $this->createInvoiceShell($property, $folio, $guest, 'tax_invoice', null, null, $userId);

            $taxableTotal = $cgst = $sgst = $igst = $grand = 0.0;
            foreach ($items as $item) {
                $taxable = round((float) $item->amount - (float) $item->tax_amount, 2);
                $calc = $this->tax->calculateLine($property->id, $taxable, now(), $interState, $this->appliesToFor($item->item_type));
                if ((float) $item->tax_amount > 0) {
                    // Embedded tax (e.g. room charge priced at booking) is authoritative.
                    $split = $this->tax->splitTax($taxable, (float) $item->tax_amount, $interState);
                    $line = [
                        'rate_percent' => $taxable > 0 ? round((float) $item->tax_amount / $taxable * 100, 3) : 0,
                        'sac_code' => $calc['sac_code'] ?? null,
                        'taxable' => $taxable, 'cgst' => $split['cgst'], 'sgst' => $split['sgst'], 'igst' => $split['igst'],
                        'total_tax' => (float) $item->tax_amount, 'line_total' => (float) $item->amount,
                    ];
                } elseif ($calc) {
                    $taxable = $calc['taxable'];
                    $line = [
                        'rate_percent' => $calc['rate_percent'], 'sac_code' => $calc['sac_code'],
                        'taxable' => $taxable, 'cgst' => $calc['cgst'], 'sgst' => $calc['sgst'], 'igst' => $calc['igst'],
                        'total_tax' => $calc['total_tax'], 'line_total' => $calc['line_total'],
                    ];
                } else {
                    $line = ['rate_percent' => 0, 'sac_code' => null, 'taxable' => $taxable, 'cgst' => 0, 'sgst' => 0, 'igst' => 0, 'total_tax' => 0, 'line_total' => $taxable];
                }

                InvoiceItem::withoutGlobalScopes()->create([
                    'tenant_id' => $folio->tenant_id, 'property_id' => $folio->property_id, 'invoice_id' => $invoice->id,
                    'folio_item_id' => $item->id, 'description' => $item->description, 'sac_code' => $line['sac_code'],
                    'quantity' => $item->quantity, 'unit_amount' => $item->unit_amount,
                    'taxable_amount' => $line['taxable'], 'gst_rate_percent' => $line['rate_percent'],
                    'cgst_amount' => $line['cgst'], 'sgst_amount' => $line['sgst'], 'igst_amount' => $line['igst'],
                    'line_total' => $line['line_total'],
                ]);
                $taxableTotal += $line['taxable'];
                $cgst += $line['cgst'];
                $sgst += $line['sgst'];
                $igst += $line['igst'];
                $grand += $line['line_total'];
            }

            $paid = (float) $folio->payments()->where('status', 'success')->sum('amount')
                - (float) $folio->refunds()->where('status', 'completed')->sum('amount');
            $invoice->update([
                'taxable_amount' => round($taxableTotal, 2), 'cgst_amount' => round($cgst, 2),
                'sgst_amount' => round($sgst, 2), 'igst_amount' => round($igst, 2),
                'total_tax' => round($cgst + $sgst + $igst, 2), 'grand_total' => round($grand, 2),
                'amount_paid' => round($paid, 2),
                'status' => $paid >= $grand ? 'paid' : ($paid > 0 ? 'partial' : 'issued'),
            ]);
            $this->folios->ledger($folio, 'invoice', 0, null, $userId, null, null, $invoice->id, null, $invoice->invoice_number);

            return $invoice->fresh('items');
        });
    }

    public function creditNote(Invoice $original, float $taxableAmount, string $reason, ?int $userId): Invoice
    {
        return $this->note($original, $taxableAmount, $reason, $userId, 'credit_note', -1);
    }

    public function debitNote(Invoice $original, float $taxableAmount, string $reason, ?int $userId): Invoice
    {
        return $this->note($original, $taxableAmount, $reason, $userId, 'debit_note', 1);
    }

    public function advanceReceipt(Payment $payment, ?int $userId): Invoice
    {
        return DB::transaction(function () use ($payment, $userId) {
            $folio = $payment->folio;
            $property = HotelProperty::withoutGlobalScopes()->whereKey($payment->property_id)->lockForUpdate()->firstOrFail();
            $guest = $folio ? $this->guestForFolio($folio) : null;
            $interState = TaxCalculationService::isInterState($property->state, $guest?->state);
            $amount = (float) $payment->amount;
            $calc = $this->tax->calculateLine($property->id, $amount, now(), $interState, 'room');
            // Amount received is tax-inclusive: back out the tax portion.
            if ($calc && $calc['rate_percent'] > 0) {
                $taxable = round($amount / (1 + $calc['rate_percent'] / 100), 2);
                $tax = round($amount - $taxable, 2);
                $split = $this->tax->splitTax($taxable, $tax, $interState);
            } else {
                $taxable = $amount;
                $split = ['cgst' => 0, 'sgst' => 0, 'igst' => 0];
                $tax = 0;
            }

            $invoice = $this->createInvoiceShell($property, $folio, $guest, 'advance_receipt', null, $payment->id, $userId);
            InvoiceItem::withoutGlobalScopes()->create([
                'tenant_id' => $payment->tenant_id, 'property_id' => $payment->property_id, 'invoice_id' => $invoice->id,
                'description' => "Advance received ({$payment->payment_method} · {$payment->payment_number})",
                'sac_code' => $calc['sac_code'] ?? null, 'quantity' => 1, 'unit_amount' => $taxable,
                'taxable_amount' => $taxable, 'gst_rate_percent' => $calc['rate_percent'] ?? 0,
                'cgst_amount' => $split['cgst'], 'sgst_amount' => $split['sgst'], 'igst_amount' => $split['igst'],
                'line_total' => $amount,
            ]);
            $invoice->update([
                'taxable_amount' => $taxable, 'cgst_amount' => $split['cgst'], 'sgst_amount' => $split['sgst'],
                'igst_amount' => $split['igst'], 'total_tax' => $tax, 'grand_total' => $amount,
                'amount_paid' => $amount, 'status' => 'paid', 'notes' => $reason ?? null,
            ]);

            return $invoice->fresh('items');
        });
    }

    // --- internals ---------------------------------------------------------

    private function note(Invoice $original, float $taxableAmount, string $reason, ?int $userId, string $type, int $sign): Invoice
    {
        return DB::transaction(function () use ($original, $taxableAmount, $reason, $userId, $type, $sign) {
            $original = Invoice::withoutGlobalScopes()->whereKey($original->id)->lockForUpdate()->firstOrFail();
            if ($original->invoice_type !== 'tax_invoice') {
                throw ValidationException::withMessages(['invoice' => 'Notes can only be issued against a tax invoice.']);
            }
            if ($taxableAmount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Note amount must be greater than zero.']);
            }
            $folio = $original->folio;
            $property = HotelProperty::withoutGlobalScopes()->whereKey($original->property_id)->lockForUpdate()->firstOrFail();
            $interState = TaxCalculationService::isInterState($property->state, $original->customer_state);
            $calc = $this->tax->calculateLine($property->id, $taxableAmount, $original->invoice_date, $interState, 'room') ?? [
                'rate_percent' => 0, 'sac_code' => null, 'cgst' => 0, 'sgst' => 0, 'igst' => 0, 'total_tax' => 0, 'line_total' => $taxableAmount,
            ];

            $invoice = $this->createInvoiceShell($property, $folio, $original->guest_id ? Guest::withoutGlobalScopes()->find($original->guest_id) : null, $type, $original->id, null, $userId);
            InvoiceItem::withoutGlobalScopes()->create([
                'tenant_id' => $original->tenant_id, 'property_id' => $original->property_id, 'invoice_id' => $invoice->id,
                'description' => ($type === 'credit_note' ? 'Credit note: ' : 'Debit note: ').$reason,
                'sac_code' => $calc['sac_code'], 'quantity' => 1, 'unit_amount' => $sign * $taxableAmount,
                'taxable_amount' => $sign * $taxableAmount, 'gst_rate_percent' => $calc['rate_percent'],
                'cgst_amount' => $sign * $calc['cgst'], 'sgst_amount' => $sign * $calc['sgst'], 'igst_amount' => $sign * $calc['igst'],
                'line_total' => $sign * $calc['line_total'],
            ]);
            $invoice->update([
                'taxable_amount' => $sign * $taxableAmount,
                'cgst_amount' => $sign * $calc['cgst'], 'sgst_amount' => $sign * $calc['sgst'], 'igst_amount' => $sign * $calc['igst'],
                'total_tax' => $sign * $calc['total_tax'], 'grand_total' => $sign * $calc['line_total'],
                'status' => 'issued', 'notes' => $reason,
            ]);

            if ($folio) {
                // Mirror the note on the folio so the balance stays consistent.
                $item = \App\Modules\Billing\Models\FolioItem::withoutGlobalScopes()->create([
                    'tenant_id' => $folio->tenant_id, 'property_id' => $folio->property_id, 'folio_id' => $folio->id,
                    'item_type' => $type, 'description' => ($type === 'credit_note' ? 'Credit note: ' : 'Debit note: ').$reason,
                    'quantity' => 1, 'unit_amount' => $sign * $taxableAmount,
                    'amount' => $sign * $calc['line_total'], 'tax_amount' => $sign * $calc['total_tax'], 'created_by' => $userId,
                ]);
                $this->folios->ledger($folio, $type, $sign * $calc['line_total'], $item, $userId, null, null, $invoice->id, null, $invoice->invoice_number);
                $folio->recalculateBalance();
                if ($folio->reservation_id) {
                    $res = Reservation::withoutGlobalScopes()->find($folio->reservation_id);
                    if ($res) {
                        $this->folios->syncReservationPayment($res);
                    }
                }
            }

            return $invoice->fresh('items');
        });
    }

    private function createInvoiceShell(HotelProperty $property, ?Folio $folio, ?Guest $guest, string $type, ?int $originalId, ?int $paymentId, ?int $userId): Invoice
    {
        $date = now();
        $fy = Invoice::financialYearFor($date);
        $seq = Invoice::withoutGlobalScopes()->where('property_id', $property->id)->where('financial_year', $fy)->where('invoice_type', $type)->count() + 1;
        $prefix = match ($type) {
            'credit_note' => 'CN',
            'debit_note' => 'DN',
            'advance_receipt' => 'ADV',
            default => $property->invoice_prefix ?: 'INV',
        };
        $number = "{$prefix}/{$fy}/".str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

        return Invoice::withoutGlobalScopes()->create([
            'tenant_id' => $property->tenant_id, 'property_id' => $property->id,
            'folio_id' => $folio?->id, 'reservation_id' => $folio?->reservation_id, 'guest_id' => $guest?->id,
            'payment_id' => $paymentId, 'original_invoice_id' => $originalId,
            'invoice_number' => $number, 'invoice_type' => $type, 'financial_year' => $fy,
            'invoice_date' => $date->toDateString(),
            'supplier_name' => $property->legal_name ?: $property->name, 'supplier_gstin' => $property->gstin,
            'supplier_state' => $property->state,
            'customer_name' => $guest?->full_name, 'customer_gstin' => $guest?->gstin,
            'customer_state' => $guest?->state, 'place_of_supply' => $guest?->state ?: $property->state,
            'created_by' => $userId,
        ]);
    }

    private function guestForFolio(Folio $folio): ?Guest
    {
        if ($folio->guest_id) {
            $guest = Guest::withoutGlobalScopes()->find($folio->guest_id);
            if ($guest) {
                return $guest;
            }
        }
        $reservation = $folio->reservation_id ? Reservation::withoutGlobalScopes()->find($folio->reservation_id) : null;

        return $reservation?->guest_id ? Guest::withoutGlobalScopes()->find($reservation->guest_id) : null;
    }

    private function appliesToFor(string $itemType): string
    {
        return match ($itemType) {
            'restaurant_charge', 'food_charge' => 'restaurant',
            default => 'room',
        };
    }
}
