<?php

namespace App\Modules\Rates\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\TenantContext;
use App\Modules\Rates\Http\Requests\RatePlanRequest;
use App\Modules\Rates\Models\RatePlan;
use App\Modules\Rooms\Models\RoomType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RatePlanController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(auth()->user()->hasPermission('rates.manage'), 403);
        $query = RatePlan::with('roomType')->withCount(['prices', 'seasonalRates', 'restrictions']);
        if ($request->filled('search')) {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$request->input('search').'%')->orWhere('code', 'like', '%'.$request->input('search').'%'));
        }
        $plans = $query->latest()->paginate(15)->withQueryString();

        return view('rates.plans.index', compact('plans'));
    }

    public function create(): View
    {
        abort_unless(auth()->user()->hasPermission('rates.manage'), 403);
        $roomTypes = RoomType::orderBy('name')->get();

        return view('rates.plans.create', compact('roomTypes'));
    }

    public function store(RatePlanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['meal_plan'] = $data['meal_plan'] ?? 'room_only';
        $data['is_refundable'] = $request->boolean('is_refundable', true);
        $data['is_active'] = $request->boolean('is_active', true);
        RatePlan::create(array_merge($data, [
            'tenant_id' => auth()->user()->tenant_id,
            'property_id' => TenantContext::$propertyId,
        ]));

        return redirect()->route('rate-plans.index')->with('status', 'Rate plan created. Set nightly prices on the rates calendar.');
    }

    public function edit(RatePlan $plan): View
    {
        abort_unless(auth()->user()->hasPermission('rates.manage'), 403);
        $roomTypes = RoomType::orderBy('name')->get();

        return view('rates.plans.edit', compact('plan', 'roomTypes'));
    }

    public function update(RatePlanRequest $request, RatePlan $plan): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('rates.manage'), 403);
        $data = $request->validated();
        $data['is_refundable'] = $request->boolean('is_refundable');
        $data['is_active'] = $request->boolean('is_active');
        $plan->update($data);

        return redirect()->route('rate-plans.index')->with('status', 'Rate plan updated.');
    }

    public function destroy(RatePlan $plan): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('rates.manage'), 403);
        $plan->delete();

        return redirect()->route('rate-plans.index')->with('status', 'Rate plan deleted.');
    }
}
