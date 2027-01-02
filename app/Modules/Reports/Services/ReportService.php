<?php

namespace App\Modules\Reports\Services;

use App\Modules\Billing\Models\FolioItem;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Refund;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Housekeeping\Models\HousekeepingTask;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLEventLog;
use App\Modules\Reservations\Models\Reservation;
use App\Modules\Rooms\Models\Room;
use Carbon\Carbon;

/**
 * Reporting (spec §19). All calculations are hotel-night based and use
 * withoutGlobalScopes + explicit property filters (tenant-safe, works
 * from scheduler/console contexts too).
 */
class ReportService
{
    /** @return array<string, mixed> */
    public function build(int $propertyId, $from, $to): array
    {
        $from = Carbon::parse($from)->startOfDay();
        $to = Carbon::parse($to)->endOfDay();
        $days = max(1, (int) $from->diffInDays($to) + ($from->equalTo($to) ? 0 : 0));
        $rangeDays = (int) $from->diffInDays($to) + 1;

        $reservations = Reservation::withoutGlobalScopes()
            ->where('property_id', $propertyId)
            ->whereDate('arrival_date', '<=', $to->toDateString())
            ->whereDate('departure_date', '>=', $from->toDateString())
            ->get();

        $active = $reservations->whereNotIn('booking_status', ['cancelled', 'no_show']);
        $soldNights = 0;
        foreach ($active as $r) {
            $start = Carbon::parse($r->arrival_date)->max($from);
            $end = Carbon::parse($r->departure_date)->min($to->copy()->addDay());
            $soldNights += max(0, (int) $start->diffInDays($end)) * (int) $r->rooms_count;
        }

        $sellableRooms = Room::withoutGlobalScopes()
            ->where('property_id', $propertyId)->where('is_active', true)
            ->whereNotIn('occupancy_status', ['out_of_order', 'out_of_service'])->count();
        $availableNights = $sellableRooms * $rangeDays;
        $occupancy = $availableNights > 0 ? round($soldNights / $availableNights * 100, 2) : 0.0;

        $roomRevenueItems = FolioItem::withoutGlobalScopes()
            ->where('property_id', $propertyId)->where('item_type', 'room_charge')
            ->whereBetween('created_at', [$from, $to])->get();
        $roomRevenue = round($roomRevenueItems->sum(fn ($i) => (float) $i->amount - (float) $i->tax_amount), 2);

        $otherItems = FolioItem::withoutGlobalScopes()
            ->where('property_id', $propertyId)->where('item_type', '!=', 'room_charge')
            ->whereBetween('created_at', [$from, $to])->get();
        $otherRevenue = round($otherItems->sum(fn ($i) => (float) $i->amount - (float) $i->tax_amount), 2);

        $adr = $soldNights > 0 ? round($roomRevenue / $soldNights, 2) : 0.0;
        $revpar = $availableNights > 0 ? round($roomRevenue / $availableNights, 2) : 0.0;

        $inRange = $reservations->filter(fn ($r) => Carbon::parse($r->arrival_date)->between($from, $to));
        $cancelled = $inRange->where('booking_status', 'cancelled');
        $arrivingInRange = Reservation::withoutGlobalScopes()->where('property_id', $propertyId)
            ->whereDate('arrival_date', '>=', $from->toDateString())->whereDate('arrival_date', '<=', $to->toDateString())->get();

        $bySource = $arrivingInRange
            ->groupBy('source')
            ->map(fn ($rows, $source) => [
                'source' => Reservation::SOURCES[$source] ?? $source,
                'reservations' => $rows->count(),
                'revenue' => round((float) $rows->sum('total_amount'), 2),
            ])->values()->sortByDesc('revenue')->values();

        $payments = Payment::withoutGlobalScopes()->where('property_id', $propertyId)
            ->where('status', 'success')->whereBetween('created_at', [$from, $to])->get();
        $refunds = Refund::withoutGlobalScopes()->where('property_id', $propertyId)
            ->where('status', 'completed')->whereBetween('created_at', [$from, $to])->get();

        $collectionsByDay = $payments->groupBy(fn ($p) => $p->created_at->toDateString())
            ->map(fn ($rows, $day) => ['date' => $day, 'amount' => round((float) $rows->sum('amount'), 2)])
            ->sortBy('date')->values();

        $invoices = Invoice::withoutGlobalScopes()->where('property_id', $propertyId)
            ->where('invoice_type', 'tax_invoice')->whereDate('invoice_date', '>=', $from->toDateString())->whereDate('invoice_date', '<=', $to->toDateString())->get();
        $gst = [
            'taxable' => round((float) $invoices->sum('taxable_amount'), 2),
            'cgst' => round((float) $invoices->sum('cgst_amount'), 2),
            'sgst' => round((float) $invoices->sum('sgst_amount'), 2),
            'igst' => round((float) $invoices->sum('igst_amount'), 2),
            'total_tax' => round((float) $invoices->sum('total_tax'), 2),
        ];

        $expenses = Expense::withoutGlobalScopes()->where('property_id', $propertyId)->where('approval_status', 'approved')
            ->whereDate('expense_date', '>=', $from->toDateString())->whereDate('expense_date', '<=', $to->toDateString())->get();

        return [
            'from' => $from->toDateString(), 'to' => $to->toDateString(), 'days' => $rangeDays,
            'occupancy_percent' => $occupancy,
            'sold_nights' => $soldNights, 'available_nights' => $availableNights, 'sellable_rooms' => $sellableRooms,
            'room_revenue' => $roomRevenue, 'other_revenue' => $otherRevenue,
            'total_revenue' => round($roomRevenue + $otherRevenue, 2),
            'adr' => $adr, 'revpar' => $revpar,
            'reservations_in_range' => $arrivingInRange->count(),
            'cancellations' => $cancelled->count(),
            'cancellation_percent' => $arrivingInRange->count() > 0 ? round($cancelled->count() / $arrivingInRange->count() * 100, 2) : 0.0,
            'no_shows' => $arrivingInRange->where('booking_status', 'no_show')->count(),
            'avg_length_of_stay' => $arrivingInRange->count() > 0 ? round((float) $arrivingInRange->avg('nights'), 2) : 0.0,
            'by_source' => $bySource,
            'collections' => round((float) $payments->sum('amount'), 2),
            'refunds' => round((float) $refunds->sum('amount'), 2),
            'collections_by_day' => $collectionsByDay,
            'outstanding' => round((float) Reservation::withoutGlobalScopes()->where('property_id', $propertyId)
                ->whereIn('booking_status', ['pending', 'confirmed', 'checked_in'])->sum('balance_amount'), 2),
            'advances' => round((float) Reservation::withoutGlobalScopes()->where('property_id', $propertyId)
                ->whereIn('booking_status', ['pending', 'confirmed', 'checked_in'])->sum('advance_payment'), 2),
            'gst' => $gst,
            'expenses_approved_total' => round((float) $expenses->sum(fn ($e) => (float) $e->amount + (float) $e->tax_amount), 2),
            'housekeeping_by_status' => HousekeepingTask::withoutGlobalScopes()->where('property_id', $propertyId)
                ->whereBetween('created_at', [$from, $to])->get()->groupBy('status')->map->count(),
            'arrivals' => Reservation::withoutGlobalScopes()->with('guest')->where('property_id', $propertyId)
                ->whereDate('arrival_date', '>=', $from->toDateString())->whereDate('arrival_date', '<=', $to->toDateString())
                ->whereIn('booking_status', ['pending', 'confirmed', 'checked_in'])->orderBy('arrival_date')->get(),
            'departures' => Reservation::withoutGlobalScopes()->with('guest')->where('property_id', $propertyId)
                ->whereDate('departure_date', '>=', $from->toDateString())->whereDate('departure_date', '<=', $to->toDateString())
                ->whereIn('booking_status', ['checked_in', 'checked_out'])->orderBy('departure_date')->get(),
            'in_house' => Reservation::withoutGlobalScopes()->with('guest')->where('property_id', $propertyId)
                ->where('booking_status', 'checked_in')->get(),
            'ota_events' => AiOSELLEventLog::withoutGlobalScopes()->where('property_id', $propertyId)
                ->where('direction', 'inbound')->whereBetween('created_at', [$from, $to])->count(),
            'ota_reservations' => Reservation::withoutGlobalScopes()->where('property_id', $propertyId)
                ->where('source', 'aiosell')->whereDate('arrival_date', '>=', $from->toDateString())->whereDate('arrival_date', '<=', $to->toDateString())->count(),
        ];
    }
}
