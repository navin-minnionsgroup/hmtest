<?php

namespace App\Modules\Rates\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\TenantContext;
use App\Modules\Rates\Http\Requests\RatePriceRequest;
use App\Modules\Rates\Http\Requests\RateRestrictionRequest;
use App\Modules\Rates\Http\Requests\SeasonalRateRequest;
use App\Modules\Rates\Models\RatePlan;
use App\Modules\Rates\Models\RatePlanPrice;
use App\Modules\Rates\Models\RateRestriction;
use App\Modules\Rates\Models\SeasonalRate;
use App\Modules\Rates\Services\RateService;
use App\Modules\Rooms\Models\RoomType;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RateCalendarController extends Controller
{
    public function __construct(private RateService $rates) {}

    public function index(Request $request): View
    {
        abort_unless(auth()->user()->hasPermission('rates.manage'), 403);

        $from = Carbon::parse($request->input('from', now()->toDateString()))->startOfDay();
        $to = Carbon::parse($request->input('to', $from->copy()->addDays(13)->toDateString()))->startOfDay();
        if ($to->lt($from)) {
            $to = $from->copy()->addDays(13);
        }
        if ($from->diffInDays($to) > 62) {
            $to = $from->copy()->addDays(62);
        }

        $calendar = $this->rates->calendar(TenantContext::$propertyId, $from, $to);
        $plans = RatePlan::orderBy('name')->get();
        $roomTypes = RoomType::orderBy('name')->get();
        $seasonals = SeasonalRate::with('ratePlan')->orderByDesc('starts_on')->paginate(10, ['*'], 'seasonal_page');
        $restrictions = RateRestriction::with(['ratePlan', 'roomType'])->orderByDesc('applies_on')->paginate(10, ['*'], 'restriction_page');
        $prices = RatePlanPrice::with(['ratePlan', 'roomType'])->orderByDesc('valid_from')->paginate(10, ['*'], 'price_page');

        return view('rates.calendar', array_merge($calendar, compact('plans', 'roomTypes', 'seasonals', 'restrictions', 'prices', 'from', 'to')));
    }

    public function storePrice(RatePriceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $this->rates->setPriceRange(
            auth()->user()->tenant_id, TenantContext::$propertyId,
            (int) $data['rate_plan_id'], (int) $data['room_type_id'],
            $data['valid_from'], $data['valid_to'], (float) $data['amount']
        );

        return redirect()->route('rates.calendar')->with('status', 'Nightly price set for the selected range.');
    }

    public function destroyPrice(RatePlanPrice $price): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('rates.manage'), 403);
        $price->delete();

        return redirect()->route('rates.calendar')->with('status', 'Price row deleted.');
    }

    public function storeSeasonal(SeasonalRateRequest $request): RedirectResponse
    {
        SeasonalRate::create(array_merge($request->validated(), [
            'tenant_id' => auth()->user()->tenant_id,
            'property_id' => TenantContext::$propertyId,
        ]));

        return redirect()->route('rates.calendar')->with('status', 'Seasonal adjustment created.');
    }

    public function destroySeasonal(SeasonalRate $seasonal): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('rates.manage'), 403);
        $seasonal->delete();

        return redirect()->route('rates.calendar')->with('status', 'Seasonal adjustment deleted.');
    }

    public function storeRestriction(RateRestrictionRequest $request): RedirectResponse
    {
        $data = $request->validated();
        RateRestriction::create(array_merge($data, [
            'tenant_id' => auth()->user()->tenant_id,
            'property_id' => TenantContext::$propertyId,
            'stop_sell' => $request->boolean('stop_sell'),
            'closed_on_arrival' => $request->boolean('closed_on_arrival'),
            'closed_on_departure' => $request->boolean('closed_on_departure'),
        ]));

        return redirect()->route('rates.calendar')->with('status', 'Restriction saved.');
    }

    public function destroyRestriction(RateRestriction $restriction): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('rates.manage'), 403);
        $restriction->delete();

        return redirect()->route('rates.calendar')->with('status', 'Restriction deleted.');
    }
}
