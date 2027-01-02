@extends('layouts.app', ['title' => 'Rate plans'])
@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-2">
        <form method="GET" class="flex flex-1 gap-2"><input name="search" value="{{ request('search') }}" placeholder="Search rate plans…" class="max-w-md"><button class="btn btn-secondary">Search</button></form>
        <a href="{{ route('rates.calendar') }}" class="btn btn-secondary">Rates calendar</a>
        <a href="{{ route('tax-rules.index') }}" class="btn btn-secondary">Tax rules</a>
        @if (auth()->user()->hasPermission('rates.manage'))<a href="{{ route('rate-plans.create') }}" class="btn btn-primary">+ New rate plan</a>@endif
    </div>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="w-full">
            <thead class="bg-gray-50"><tr><th class="table-th">Rate plan</th><th class="table-th">Room category</th><th class="table-th">Meal plan</th><th class="table-th">Pricing</th><th class="table-th">Status</th><th class="table-th text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($plans as $plan)
                <tr>
                    <td class="table-td"><span class="font-semibold">{{ $plan->name }}</span><span class="block text-xs text-gray-400">{{ $plan->code }} · {{ $plan->is_refundable ? 'Refundable' : 'Non-refundable' }}</span></td>
                    <td class="table-td">{{ $plan->roomType?->name ?? '—' }}</td>
                    <td class="table-td">{{ str_replace('_', ' ', $plan->meal_plan) }}</td>
                    <td class="table-td">{{ $plan->prices_count }} price row(s), {{ $plan->seasonal_rates_count }} seasonal, {{ $plan->restrictions_count }} restriction(s)</td>
                    <td class="table-td"><span class="badge {{ $plan->is_active ? 'bg-teal-100 text-teal-800' : 'bg-gray-100 text-gray-600' }}">{{ $plan->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td class="table-td whitespace-nowrap text-right">
                        @if (auth()->user()->hasPermission('rates.manage'))
                            <a href="{{ route('rate-plans.edit', $plan) }}" class="btn btn-secondary btn-sm">Edit</a>
                            <form method="POST" action="{{ route('rate-plans.destroy', $plan) }}" class="inline" onsubmit="return confirm('Delete {{ $plan->name }}?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Delete</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="table-td py-8 text-center text-gray-500">No rate plans yet.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-gray-100 px-4 py-3">{{ $plans->links() }}</div>
    </div>
@endsection
