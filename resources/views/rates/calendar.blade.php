@extends('layouts.app', ['title' => 'Rates calendar'])
@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-2">
        <h2 class="text-lg font-bold">Rates calendar</h2>
        <form method="GET" class="ml-auto flex flex-wrap items-end gap-2">
            <div><label>From</label><input type="date" name="from" value="{{ $from->toDateString() }}"></div>
            <div><label>To</label><input type="date" name="to" value="{{ $to->toDateString() }}"></div>
            <button class="btn btn-secondary">View</button>
        </form>
        <a href="{{ route('rate-plans.index') }}" class="btn btn-secondary">Rate plans</a>
        <a href="{{ route('tax-rules.index') }}" class="btn btn-secondary">Tax rules</a>
    </div>
    <p class="mb-4 text-sm text-gray-500">Prices shown are the resolved nightly rate per room (plan price or room-type base rate, plus seasonal adjustments). Cells flagged with restrictions are enforced when a reservation is created or modified.</p>

    <div class="card mb-6 overflow-hidden">
        <div class="overflow-x-auto"><table class="w-full">
            <thead class="bg-gray-50"><tr>
                <th class="table-th whitespace-nowrap">Plan / category</th>
                @foreach ($dates as $date)
                    <th class="table-th whitespace-nowrap">{{ \Carbon\Carbon::parse($date)->format('d M') }}<span class="block text-[10px] font-normal text-gray-400">{{ \Carbon\Carbon::parse($date)->format('D') }}</span></th>
                @endforeach
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($rows as $row)
                <tr>
                    <td class="table-td whitespace-nowrap"><span class="font-semibold">{{ $row['plan']->name }}</span><span class="block text-xs text-gray-400">{{ $row['room_type']->name }}</span></td>
                    @foreach ($dates as $date)
                        @php $cell = $row['cells'][$date]; $blocked = $cell['restrictions']->contains(fn ($r) => $r->stop_sell); @endphp
                        <td class="table-td whitespace-nowrap {{ $blocked ? 'bg-red-50 text-red-700' : '' }}">
                            ₹{{ number_format($cell['price'], 0) }}
                            @foreach ($cell['restrictions'] as $r)
                                <span class="block text-[10px] font-semibold text-red-600">
                                    @if ($r->stop_sell) STOP-SELL @endif
                                    @if ($r->closed_on_arrival) CTA @endif
                                    @if ($r->closed_on_departure) CTD @endif
                                    @if ($r->min_stay) MIN {{ $r->min_stay }}N @endif
                                    @if ($r->max_stay) MAX {{ $r->max_stay }}N @endif
                                </span>
                            @endforeach
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($dates) + 1 }}" class="table-td py-8 text-center text-gray-500">No rate plans with a room category yet. Create a rate plan first.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Nightly prices --}}
        <section class="card p-5">
            <h3 class="mb-4 font-bold">Set nightly price (range)</h3>
            <form method="POST" action="{{ route('rates.prices.store') }}" class="grid gap-3">@csrf
                <div><label>Rate plan *</label>
                    <select name="rate_plan_id" required><option value="">Select…</option>
                    @foreach ($plans as $plan)<option value="{{ $plan->id }}" @selected((int) old('rate_plan_id') === $plan->id)>{{ $plan->name }} ({{ $plan->code }})</option>@endforeach
                    </select></div>
                <div><label>Room category *</label>
                    <select name="room_type_id" required><option value="">Select…</option>
                    @foreach ($roomTypes as $type)<option value="{{ $type->id }}" @selected((int) old('room_type_id') === $type->id)>{{ $type->name }}</option>@endforeach
                    </select></div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label>From *</label><input type="date" name="valid_from" value="{{ old('valid_from', $from->toDateString()) }}" required></div>
                    <div><label>To *</label><input type="date" name="valid_to" value="{{ old('valid_to', $to->toDateString()) }}" required></div>
                </div>
                <div><label>Nightly amount (₹) *</label><input type="number" step="0.01" min="0" name="amount" value="{{ old('amount') }}" required></div>
                <p class="text-xs text-gray-500">Overlapping price rows in the range are trimmed or replaced.</p>
                <button class="btn btn-primary">Set price</button>
            </form>
            <h4 class="mb-2 mt-6 font-semibold">Price rows</h4>
            <ul class="divide-y divide-gray-100 text-sm">
            @forelse ($prices as $price)
                <li class="flex items-center gap-2 py-2">
                    <span class="flex-1">{{ $price->ratePlan?->name }} · {{ $price->roomType?->name }}<span class="block text-xs text-gray-400">{{ $price->valid_from->format('d M Y') }} – {{ $price->valid_to?->format('d M Y') ?? 'open' }} · ₹{{ number_format((float) $price->amount, 2) }}</span></span>
                    <form method="POST" action="{{ route('rates.prices.destroy', $price) }}" onsubmit="return confirm('Delete this price row?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Delete</button></form>
                </li>
            @empty
                <li class="py-2 text-gray-500">No price rows — base rates apply.</li>
            @endforelse
            </ul>
            <div class="mt-2">{{ $prices->links() }}</div>
        </section>

        {{-- Seasonal adjustments --}}
        <section class="card p-5">
            <h3 class="mb-4 font-bold">Seasonal adjustment</h3>
            <form method="POST" action="{{ route('rates.seasonal.store') }}" class="grid gap-3">@csrf
                <div><label>Rate plan *</label>
                    <select name="rate_plan_id" required><option value="">Select…</option>
                    @foreach ($plans as $plan)<option value="{{ $plan->id }}" @selected((int) old('rate_plan_id') === $plan->id)>{{ $plan->name }} ({{ $plan->code }})</option>@endforeach
                    </select></div>
                <div><label>Name *</label><input name="name" value="{{ old('name') }}" required placeholder="Peak season"></div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label>Starts on *</label><input type="date" name="starts_on" value="{{ old('starts_on', $from->toDateString()) }}" required></div>
                    <div><label>Ends on *</label><input type="date" name="ends_on" value="{{ old('ends_on', $to->toDateString()) }}" required></div>
                </div>
                <div><label>Adjustment % *</label><input type="number" step="0.01" name="adjustment_percent" value="{{ old('adjustment_percent') }}" required placeholder="+20 for peak, -10 for off-season"></div>
                <button class="btn btn-primary">Add seasonal adjustment</button>
            </form>
            <h4 class="mb-2 mt-6 font-semibold">Seasonal adjustments</h4>
            <ul class="divide-y divide-gray-100 text-sm">
            @forelse ($seasonals as $seasonal)
                <li class="flex items-center gap-2 py-2">
                    <span class="flex-1">{{ $seasonal->name }} · {{ $seasonal->ratePlan?->name }}<span class="block text-xs text-gray-400">{{ $seasonal->starts_on->format('d M Y') }} – {{ $seasonal->ends_on->format('d M Y') }} · {{ number_format((float) $seasonal->adjustment_percent, 2) }}%</span></span>
                    <form method="POST" action="{{ route('rates.seasonal.destroy', $seasonal) }}" onsubmit="return confirm('Delete this seasonal adjustment?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Delete</button></form>
                </li>
            @empty
                <li class="py-2 text-gray-500">None configured.</li>
            @endforelse
            </ul>
            <div class="mt-2">{{ $seasonals->links() }}</div>
        </section>

        {{-- Restrictions --}}
        <section class="card p-5">
            <h3 class="mb-4 font-bold">Restriction for a date</h3>
            <form method="POST" action="{{ route('rates.restrictions.store') }}" class="grid gap-3">@csrf
                <div><label>Date *</label><input type="date" name="applies_on" value="{{ old('applies_on', $from->toDateString()) }}" required></div>
                <div><label>Rate plan (blank = all)</label>
                    <select name="rate_plan_id"><option value="">All plans</option>
                    @foreach ($plans as $plan)<option value="{{ $plan->id }}" @selected((int) old('rate_plan_id') === $plan->id)>{{ $plan->name }}</option>@endforeach
                    </select></div>
                <div><label>Room category (blank = all)</label>
                    <select name="room_type_id"><option value="">All categories</option>
                    @foreach ($roomTypes as $type)<option value="{{ $type->id }}" @selected((int) old('room_type_id') === $type->id)>{{ $type->name }}</option>@endforeach
                    </select></div>
                <label class="flex items-center gap-2 text-sm normal-case tracking-normal text-gray-800"><input type="checkbox" name="stop_sell" value="1" class="w-auto" @checked(old('stop_sell'))> Stop-sell (no bookings covering this night)</label>
                <label class="flex items-center gap-2 text-sm normal-case tracking-normal text-gray-800"><input type="checkbox" name="closed_on_arrival" value="1" class="w-auto" @checked(old('closed_on_arrival'))> Closed on arrival</label>
                <label class="flex items-center gap-2 text-sm normal-case tracking-normal text-gray-800"><input type="checkbox" name="closed_on_departure" value="1" class="w-auto" @checked(old('closed_on_departure'))> Closed on departure</label>
                <div class="grid grid-cols-2 gap-2">
                    <div><label>Min stay (nights)</label><input type="number" min="1" name="min_stay" value="{{ old('min_stay') }}"></div>
                    <div><label>Max stay (nights)</label><input type="number" min="1" name="max_stay" value="{{ old('max_stay') }}"></div>
                </div>
                <button class="btn btn-primary">Save restriction</button>
            </form>
            <h4 class="mb-2 mt-6 font-semibold">Restrictions</h4>
            <ul class="divide-y divide-gray-100 text-sm">
            @forelse ($restrictions as $restriction)
                <li class="flex items-center gap-2 py-2">
                    <span class="flex-1">{{ $restriction->applies_on->format('d M Y') }}<span class="block text-xs text-gray-400">{{ $restriction->ratePlan?->name ?? 'All plans' }} · {{ $restriction->roomType?->name ?? 'All categories' }} · {{ collect([ $restriction->stop_sell ? 'Stop-sell' : null, $restriction->closed_on_arrival ? 'CTA' : null, $restriction->closed_on_departure ? 'CTD' : null, $restriction->min_stay ? 'Min '.$restriction->min_stay.'N' : null, $restriction->max_stay ? 'Max '.$restriction->max_stay.'N' : null ])->filter()->implode(', ') }}</span></span>
                    <form method="POST" action="{{ route('rates.restrictions.destroy', $restriction) }}" onsubmit="return confirm('Delete this restriction?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Delete</button></form>
                </li>
            @empty
                <li class="py-2 text-gray-500">None configured.</li>
            @endforelse
            </ul>
            <div class="mt-2">{{ $restrictions->links() }}</div>
        </section>
    </div>
@endsection
