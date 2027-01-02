<?php

namespace App\Modules\Rates\Services;

use App\Modules\Rates\Models\RatePlan;
use App\Modules\Rates\Models\RatePlanPrice;
use App\Modules\Rates\Models\RateRestriction;
use App\Modules\Rates\Models\SeasonalRate;
use App\Modules\Rooms\Models\RoomType;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Phase 7 — Rates & Revenue.
 *
 * Nightly price resolution (in order):
 *  1. The RatePlanPrice valid on that night for (rate plan, room type),
 *     latest valid_from winning when rows overlap.
 *  2. The room type's base_rate when no price row covers the night.
 *  3. Every SeasonalRate covering the night for that plan stacks its
 *     adjustment_percent multiplicatively, e.g. +10% then -5%.
 *
 * Restrictions (rate_restrictions) are enforced by assertBookable():
 * stop_sell on any night, closed_on_arrival on the arrival date,
 * closed_on_departure on the departure date, and min/max stay taken
 * from restrictions on the arrival date. A null rate_plan_id /
 * room_type_id on a restriction row is a wildcard.
 */
class RateService
{
    public function nightlyPrice(int $propertyId, ?int $ratePlanId, RoomType $roomType, $date): float
    {
        $date = Carbon::parse($date)->startOfDay();
        $amount = (float) $roomType->base_rate;

        if ($ratePlanId) {
            $row = RatePlanPrice::withoutGlobalScopes()
                ->where('property_id', $propertyId)
                ->where('rate_plan_id', $ratePlanId)
                ->where('room_type_id', $roomType->id)
                ->whereDate('valid_from', '<=', $date->toDateString())
                ->where(fn ($q) => $q->whereNull('valid_to')->orWhereDate('valid_to', '>=', $date->toDateString()))
                ->latest('valid_from')->first();
            if ($row) {
                $amount = (float) $row->amount;
            }

            $seasonals = SeasonalRate::withoutGlobalScopes()
                ->where('property_id', $propertyId)
                ->where('rate_plan_id', $ratePlanId)
                ->whereDate('starts_on', '<=', $date->toDateString())
                ->whereDate('ends_on', '>=', $date->toDateString())
                ->orderBy('starts_on')->get();
            foreach ($seasonals as $seasonal) {
                $amount *= 1 + ((float) $seasonal->adjustment_percent / 100);
            }
        }

        return round($amount, 2);
    }

    /**
     * @return array{nights:int, nightly:array<string,float>, room_subtotal:float, average_rate:float}
     */
    public function priceStay(int $propertyId, ?int $ratePlanId, RoomType $roomType, $arrival, $departure, int $roomsCount = 1, bool $enforceRestrictions = true): array
    {
        $arrival = Carbon::parse($arrival)->startOfDay();
        $departure = Carbon::parse($departure)->startOfDay();
        $nights = max(0, (int) $arrival->diffInDays($departure));

        if ($enforceRestrictions && $nights > 0) {
            $this->assertBookable($propertyId, $ratePlanId, $roomType->id ?? null, $arrival, $departure);
        }

        $nightly = [];
        for ($day = $arrival->copy(); $day->lt($departure); $day->addDay()) {
            $nightly[$day->toDateString()] = $this->nightlyPrice($propertyId, $ratePlanId, $roomType, $day);
        }

        $subtotal = round(array_sum($nightly) * max(1, $roomsCount), 2);

        return [
            'nights' => $nights,
            'nightly' => $nightly,
            'room_subtotal' => $subtotal,
            'average_rate' => $nights > 0 ? round($subtotal / ($nights * max(1, $roomsCount)), 2) : 0.0,
        ];
    }

    /** @throws ValidationException */
    public function assertBookable(int $propertyId, ?int $ratePlanId, ?int $roomTypeId, $arrival, $departure): void
    {
        $arrival = Carbon::parse($arrival)->startOfDay();
        $departure = Carbon::parse($departure)->startOfDay();
        $nights = (int) $arrival->diffInDays($departure);
        if ($nights < 1) {
            return;
        }

        $rows = RateRestriction::withoutGlobalScopes()
            ->where('property_id', $propertyId)
            ->whereDate('applies_on', '>=', $arrival->toDateString())
            ->whereDate('applies_on', '<=', $departure->toDateString())
            ->get()
            ->filter(fn (RateRestriction $r) => $r->appliesTo($ratePlanId, $roomTypeId));

        $errors = [];
        foreach ($rows as $row) {
            $on = $row->applies_on->toDateString();
            if ($row->stop_sell && $on >= $arrival->toDateString() && $on < $departure->toDateString()) {
                $errors[] = "Sales are stopped for {$on} (stop-sell).";
            }
            if ($row->closed_on_arrival && $on === $arrival->toDateString()) {
                $errors[] = "Arrivals are closed on {$on}.";
            }
            if ($row->closed_on_departure && $on === $departure->toDateString()) {
                $errors[] = "Departures are closed on {$on}.";
            }
            if ($on === $arrival->toDateString()) {
                if ($row->min_stay && $nights < (int) $row->min_stay) {
                    $errors[] = "Minimum stay is {$row->min_stay} night(s) for arrivals on {$on}.";
                }
                if ($row->max_stay && $nights > (int) $row->max_stay) {
                    $errors[] = "Maximum stay is {$row->max_stay} night(s) for arrivals on {$on}.";
                }
            }
        }

        if ($errors) {
            throw ValidationException::withMessages(['arrival_date' => array_values(array_unique($errors))]);
        }
    }

    /**
     * Set a nightly amount for an inclusive date range. Overlapping price
     * rows are trimmed (or deleted when fully inside the range) so the new
     * row is authoritative for the range.
     */
    public function setPriceRange(int $tenantId, int $propertyId, int $ratePlanId, int $roomTypeId, $from, $to, float $amount): RatePlanPrice
    {
        return DB::transaction(function () use ($tenantId, $propertyId, $ratePlanId, $roomTypeId, $from, $to, $amount) {
            $from = Carbon::parse($from)->startOfDay();
            $to = Carbon::parse($to)->startOfDay();

            $overlapping = RatePlanPrice::withoutGlobalScopes()
                ->where('property_id', $propertyId)
                ->where('rate_plan_id', $ratePlanId)
                ->where('room_type_id', $roomTypeId)
                ->whereDate('valid_from', '<=', $to->toDateString())
                ->where(fn ($q) => $q->whereNull('valid_to')->orWhereDate('valid_to', '>=', $from->toDateString()))
                ->lockForUpdate()->get();

            foreach ($overlapping as $row) {
                $rowFrom = Carbon::parse($row->valid_from)->startOfDay();
                $rowTo = $row->valid_to ? Carbon::parse($row->valid_to)->startOfDay() : null;
                $startsBefore = $rowFrom->lt($from);
                $endsAfter = $rowTo === null || $rowTo->gt($to);

                if ($startsBefore && $endsAfter) {
                    // Split: keep head, and re-create the tail after the new range.
                    $row->update(['valid_to' => $from->copy()->subDay()->toDateString()]);
                    RatePlanPrice::withoutGlobalScopes()->create([
                        'tenant_id' => $tenantId, 'property_id' => $propertyId,
                        'rate_plan_id' => $ratePlanId, 'room_type_id' => $roomTypeId,
                        'valid_from' => $to->copy()->addDay()->toDateString(),
                        'valid_to' => $rowTo?->toDateString(),
                        'amount' => $row->amount,
                    ]);
                } elseif ($startsBefore) {
                    $row->update(['valid_to' => $from->copy()->subDay()->toDateString()]);
                } elseif ($endsAfter) {
                    $row->update(['valid_from' => $to->copy()->addDay()->toDateString()]);
                } else {
                    $row->delete();
                }
            }

            return RatePlanPrice::withoutGlobalScopes()->create([
                'tenant_id' => $tenantId, 'property_id' => $propertyId,
                'rate_plan_id' => $ratePlanId, 'room_type_id' => $roomTypeId,
                'valid_from' => $from->toDateString(), 'valid_to' => $to->toDateString(),
                'amount' => round($amount, 2),
            ]);
        });
    }

    /**
     * Calendar grid data for the rates UI: one row per (plan, room type)
     * priced for the plan; cells carry the resolved nightly price plus any
     * restriction flags for that date.
     *
     * @return array{dates: string[], rows: array<int, array{plan: RatePlan, room_type: RoomType, cells: array<string, array{price: float, restrictions: RateRestriction[]}>}>}
     */
    public function calendar(int $propertyId, $from, $to): array
    {
        $from = Carbon::parse($from)->startOfDay();
        $to = Carbon::parse($to)->startOfDay();
        $dates = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $dates[] = $d->toDateString();
        }

        $plans = RatePlan::withoutGlobalScopes()
            ->with(['roomType'])
            ->where('property_id', $propertyId)
            ->orderBy('name')->get();

        $restrictions = RateRestriction::withoutGlobalScopes()
            ->where('property_id', $propertyId)
            ->whereDate('applies_on', '>=', $from->toDateString())
            ->whereDate('applies_on', '<=', $to->toDateString())
            ->get()
            ->groupBy(fn (RateRestriction $r) => $r->applies_on->toDateString());

        $rows = [];
        foreach ($plans as $plan) {
            $roomTypeIds = $plan->prices()->distinct()->pluck('room_type_id')->all();
            if (! $roomTypeIds && $plan->room_type_id) {
                $roomTypeIds = [$plan->room_type_id];
            }
            foreach ($roomTypeIds as $roomTypeId) {
                $roomType = $plan->room_type && (int) $plan->room_type->id === (int) $roomTypeId
                    ? $plan->room_type
                    : RoomType::withoutGlobalScopes()->where('property_id', $propertyId)->find($roomTypeId);
                if (! $roomType) {
                    continue;
                }
                $cells = [];
                foreach ($dates as $date) {
                    $cells[$date] = [
                        'price' => $this->nightlyPrice($propertyId, $plan->id, $roomType, $date),
                        'restrictions' => ($restrictions[$date] ?? collect())
                            ->filter(fn (RateRestriction $r) => $r->appliesTo($plan->id, $roomType->id))->values(),
                    ];
                }
                $rows[] = ['plan' => $plan, 'room_type' => $roomType, 'cells' => $cells];
            }
        }

        return ['dates' => $dates, 'rows' => $rows];
    }
}
