@extends('layouts.app', ['title' => 'Cashier shifts'])
@section('content')
    <div class="mb-4 flex justify-end"><a href="{{ route('billing.index') }}" class="btn btn-secondary">← Billing</a></div>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="w-full">
            <thead class="bg-gray-50"><tr><th class="table-th">Cashier</th><th class="table-th">Opened</th><th class="table-th">Opening</th><th class="table-th">Cash sales</th><th class="table-th">Cash refunds</th><th class="table-th">Expected</th><th class="table-th">Counted</th><th class="table-th">Variance</th><th class="table-th">Status</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($shifts as $shift)
                <tr>
                    <td class="table-td font-semibold">{{ $shift->user?->name }}</td>
                    <td class="table-td">{{ $shift->opened_at->format('d M Y, h:i A') }}</td>
                    <td class="table-td">₹{{ number_format((float) $shift->opening_cash, 2) }}</td>
                    <td class="table-td">₹{{ number_format((float) $shift->cash_sales, 2) }}</td>
                    <td class="table-td">₹{{ number_format((float) $shift->cash_refunds, 2) }}</td>
                    <td class="table-td">{{ $shift->expected_cash !== null ? '₹'.number_format((float) $shift->expected_cash, 2) : '—' }}</td>
                    <td class="table-td">{{ $shift->closing_cash_counted !== null ? '₹'.number_format((float) $shift->closing_cash_counted, 2) : '—' }}</td>
                    <td class="table-td">{{ $shift->variance !== null ? '₹'.number_format($shift->variance, 2) : '—' }}</td>
                    <td class="table-td"><span class="badge {{ $shift->status === 'open' ? 'bg-amber-100 text-amber-800' : 'bg-teal-100 text-teal-800' }}">{{ $shift->status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="9" class="table-td py-8 text-center text-gray-500">No shifts yet. Open one from the Billing page.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-gray-100 px-4 py-3">{{ $shifts->links() }}</div>
    </div>
@endsection
