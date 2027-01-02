@extends('layouts.app', ['title' => 'Tax rules'])
@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-2">
        <h2 class="text-lg font-bold">Tax rules</h2>
        <span class="flex-1"></span>
        <a href="{{ route('rates.calendar') }}" class="btn btn-secondary">Rates calendar</a>
        @if (auth()->user()->hasPermission('rates.manage'))<a href="{{ route('tax-rules.create') }}" class="btn btn-primary">+ New tax rule</a>@endif
    </div>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="w-full">
            <thead class="bg-gray-50"><tr><th class="table-th">Rule</th><th class="table-th">Rate</th><th class="table-th">Applies to</th><th class="table-th">Effective</th><th class="table-th">Slab (per night)</th><th class="table-th">Status</th><th class="table-th text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($taxRules as $rule)
                <tr>
                    <td class="table-td"><span class="font-semibold">{{ $rule->name }}</span><span class="block text-xs text-gray-400">{{ strtoupper($rule->tax_type) }}{{ $rule->sac_code ? ' · SAC '.$rule->sac_code : '' }}</span></td>
                    <td class="table-td">{{ rtrim(rtrim(number_format((float) $rule->rate_percent, 3), '0'), '.') }}%</td>
                    <td class="table-td">{{ ucfirst($rule->applies_to) }}</td>
                    <td class="table-td">{{ $rule->effective_from->format('d M Y') }} – {{ $rule->effective_to?->format('d M Y') ?? 'open' }}</td>
                    <td class="table-td">{{ $rule->amount_from !== null ? '₹'.number_format((float) $rule->amount_from, 2) : '—' }} – {{ $rule->amount_to !== null ? '₹'.number_format((float) $rule->amount_to, 2) : '—' }}</td>
                    <td class="table-td"><span class="badge {{ $rule->is_active ? 'bg-teal-100 text-teal-800' : 'bg-gray-100 text-gray-600' }}">{{ $rule->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td class="table-td whitespace-nowrap text-right">
                        @if (auth()->user()->hasPermission('rates.manage'))
                            <a href="{{ route('tax-rules.edit', $rule) }}" class="btn btn-secondary btn-sm">Edit</a>
                            <form method="POST" action="{{ route('tax-rules.destroy', $rule) }}" class="inline" onsubmit="return confirm('Delete {{ $rule->name }}?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Delete</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="table-td py-8 text-center text-gray-500">No tax rules yet. Reservations will be priced without tax.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-gray-100 px-4 py-3">{{ $taxRules->links() }}</div>
    </div>
@endsection
