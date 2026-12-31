<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\CashierShift;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Refund;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashierShiftService
{
    public function open(int $tenantId, int $propertyId, int $userId, float $openingCash): CashierShift
    {
        return DB::transaction(function () use ($tenantId, $propertyId, $userId, $openingCash) {
            $open = CashierShift::withoutGlobalScopes()
                ->where('property_id', $propertyId)->where('user_id', $userId)->where('status', 'open')
                ->lockForUpdate()->first();
            if ($open) {
                throw ValidationException::withMessages(['shift' => 'You already have an open cashier shift for this property (opened '.$open->opened_at->format('d M Y, h:i A').').']);
            }

            return CashierShift::withoutGlobalScopes()->create([
                'tenant_id' => $tenantId, 'property_id' => $propertyId, 'user_id' => $userId,
                'status' => 'open', 'opened_at' => now(), 'opening_cash' => $openingCash,
            ]);
        });
    }

    public function close(CashierShift $shift, float $countedCash, ?string $notes = null): CashierShift
    {
        return DB::transaction(function () use ($shift, $countedCash, $notes) {
            $shift = CashierShift::withoutGlobalScopes()->whereKey($shift->id)->lockForUpdate()->firstOrFail();
            if ($shift->status !== 'open') {
                throw ValidationException::withMessages(['shift' => 'This shift is already closed.']);
            }
            $cashSales = (float) Payment::withoutGlobalScopes()
                ->where('cashier_shift_id', $shift->id)->where('payment_method', 'cash')->where('status', 'success')->sum('amount');
            $cashRefunds = (float) Refund::withoutGlobalScopes()
                ->where('property_id', $shift->property_id)->where('refund_method', 'cash')
                ->where('status', 'completed')->where('created_by', $shift->user_id)
                ->whereBetween('created_at', [$shift->opened_at, now()])->sum('amount');
            $expected = round((float) $shift->opening_cash + $cashSales - $cashRefunds, 2);

            $shift->update([
                'status' => 'closed', 'closed_at' => now(), 'closing_cash_counted' => $countedCash,
                'expected_cash' => $expected, 'cash_sales' => $cashSales, 'cash_refunds' => $cashRefunds, 'notes' => $notes,
            ]);

            return $shift->fresh();
        });
    }

    public function openShiftFor(int $propertyId, int $userId): ?CashierShift
    {
        return CashierShift::withoutGlobalScopes()
            ->where('property_id', $propertyId)->where('user_id', $userId)->where('status', 'open')->first();
    }
}
