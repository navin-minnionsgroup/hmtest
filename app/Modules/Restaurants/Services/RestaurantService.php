<?php

namespace App\Modules\Restaurants\Services;

use App\Modules\Billing\Services\FolioService;
use App\Modules\Restaurants\Models\MenuItem;
use App\Modules\Restaurants\Models\Outlet;
use App\Modules\Restaurants\Models\RestaurantOrder;
use App\Modules\Reservations\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RestaurantService
{
    /**
     * Create an order from POS lines: [['menu_item_id'=>id,'quantity'=>n], ...]
     * For room_charge orders the reservation must be currently checked in —
     * only authorised staff may post to occupied rooms (spec §17).
     */
    public function createOrder(array $data, int $tenantId, int $propertyId, ?int $userId): RestaurantOrder
    {
        return DB::transaction(function () use ($data, $tenantId, $propertyId, $userId) {
            $outlet = Outlet::withoutGlobalScopes()->whereKey($data['outlet_id'])->where('property_id', $propertyId)->firstOrFail();
            $lines = $data['lines'] ?? [];
            if ($lines === []) {
                throw ValidationException::withMessages(['lines' => 'An order needs at least one item.']);
            }

            $isRoomCharge = ($data['order_type'] ?? 'dine_in') === 'room_charge';
            $reservation = null;
            $folio = null;
            if ($isRoomCharge) {
                if (empty($data['reservation_id'])) {
                    throw ValidationException::withMessages(['reservation_id' => 'Select a checked-in reservation for room posting.']);
                }
                $reservation = Reservation::withoutGlobalScopes()
                    ->whereKey($data['reservation_id'])->where('property_id', $propertyId)->lockForUpdate()->firstOrFail();
                if ($reservation->booking_status !== 'checked_in') {
                    throw ValidationException::withMessages(['reservation_id' => 'Restaurant charges can only be posted to rooms with a currently checked-in guest.']);
                }
                $folio = $reservation->folio;
                abort_unless($folio, 422, 'Reservation has no open folio.');
            }

            $subtotal = $tax = 0.0;
            $orderItems = [];
            foreach ($lines as $line) {
                $menuItem = MenuItem::withoutGlobalScopes()->whereKey($line['menu_item_id'])
                    ->where('property_id', $propertyId)->where('is_available', true)->firstOrFail();
                $qty = max(0.01, (float) ($line['quantity'] ?? 1));
                $rate = (float) ($menuItem->tax_percent ?? $outlet->default_tax_percent ?? 0);
                $base = round($qty * (float) $menuItem->price, 2);
                $lineTax = round($base * $rate / 100, 2);
                $subtotal += $base;
                $tax += $lineTax;
                $orderItems[] = [
                    'menu_item' => $menuItem, 'quantity' => $qty, 'rate' => $rate,
                    'amount' => round($base + $lineTax, 2), 'base' => $base,
                ];
            }
            $discount = round((float) ($data['discount_amount'] ?? 0), 2);
            $total = round($subtotal + $tax - $discount, 2);
            if ($total < 0) {
                throw ValidationException::withMessages(['discount_amount' => 'Discount cannot exceed the order total.']);
            }

            $number = 'ORD-'.$propertyId.'-'.str_pad((string) (RestaurantOrder::withoutGlobalScopes()->where('property_id', $propertyId)->withTrashed()->count() + 1), 5, '0', STR_PAD_LEFT);
            $order = RestaurantOrder::withoutGlobalScopes()->create([
                'tenant_id' => $tenantId, 'property_id' => $propertyId, 'outlet_id' => $outlet->id,
                'restaurant_table_id' => $data['restaurant_table_id'] ?? null,
                'reservation_id' => $reservation?->id, 'folio_id' => $folio?->id,
                'order_number' => $number,
                'order_type' => $isRoomCharge ? 'room_charge' : ($data['order_type'] ?? 'dine_in'),
                'status' => 'pending', 'payment_status' => $isRoomCharge ? 'posted_to_room' : 'unpaid',
                'customer_name' => $data['customer_name'] ?? $reservation?->guest?->full_name,
                'subtotal' => round($subtotal, 2), 'tax_amount' => round($tax, 2),
                'discount_amount' => $discount, 'total_amount' => $total,
                'payment_method' => $data['payment_method'] ?? null,
                'notes' => $data['notes'] ?? null, 'created_by' => $userId,
            ]);
            foreach ($orderItems as $row) {
                $order->items()->create([
                    'tenant_id' => $tenantId, 'property_id' => $propertyId,
                    'menu_item_id' => $row['menu_item']->id, 'item_name' => $row['menu_item']->name,
                    'quantity' => $row['quantity'], 'unit_price' => $row['menu_item']->price,
                    'tax_percent' => $row['rate'], 'amount' => $row['amount'],
                ]);
            }

            if ($folio && $isRoomCharge) {
                // Post as a single folio line (gross, tax already inside order totals).
                app(FolioService::class)->addPrecomputedCharge(
                    $folio, 'restaurant_charge',
                    "Restaurant order {$number} ({$outlet->name})",
                    1, $total, $total, $tax, $userId
                );
            }

            return $order->fresh('items');
        });
    }

    public function advanceStatus(RestaurantOrder $order, string $to): RestaurantOrder
    {
        $flow = ['pending' => ['preparing', 'cancelled'], 'preparing' => ['served', 'cancelled'], 'served' => ['billed']];
        if (! in_array($to, $flow[$order->status] ?? [], true)) {
            throw ValidationException::withMessages(['status' => "Cannot move order from {$order->status} to {$to}."]);
        }
        $order->update(['status' => $to]);

        return $order->fresh('items');
    }

    /** Settle a dine-in/takeaway bill with a counter payment. */
    public function settleWithPayment(RestaurantOrder $order, string $method, ?int $userId): RestaurantOrder
    {
        if ($order->order_type === 'room_charge') {
            throw ValidationException::withMessages(['order' => 'Room-charge orders are settled through the guest folio, not at the outlet.']);
        }
        if ($order->status === 'billed' && $order->payment_status === 'paid') {
            return $order;
        }
        $order->update([
            'status' => 'billed', 'payment_status' => 'paid', 'payment_method' => $method,
        ]);

        return $order->fresh('items');
    }
}
