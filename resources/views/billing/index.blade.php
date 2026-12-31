@extends('layouts.app', ['title' => 'Billing'])
@section('content')
    <div class="mb-5 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Collected today</p><p class="mt-2 text-3xl font-bold">₹{{ number_format((float) $todayCollections, 0) }}</p><p class="text-xs text-gray-400">Refunds today: ₹{{ number_format((float) $todayRefunds, 0) }}</p></div>
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Open folios</p><p class="mt-2 text-3xl font-bold">{{ $openFolios->total() }}</p></div>
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Outstanding (open folios)</p><p class="mt-2 text-3xl font-bold">₹{{ number_format($openFolios->sum('balance_amount'), 0) }}</p><p class="text-xs text-gray-400">Current page</p></div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">GST this FY ({{ $fy }})</p>
            <p class="mt-2 text-sm leading-relaxed">CGST ₹{{ number_format((float) $gst->cgst, 0) }} · SGST ₹{{ number_format((float) $gst->sgst, 0) }}<br>IGST ₹{{ number_format((float) $gst->igst, 0) }} · Total ₹{{ number_format((float) $gst->total_tax, 0) }}</p>
        </div>
    </div>

    <div class="mb-5 grid gap-4 lg:grid-cols-3">
        <div class="card p-5">
            <h3 class="mb-2 font-bold">My cashier shift</h3>
            @if ($openShift)
                <p class="text-sm text-gray-600">Open since {{ $openShift->opened_at->format('d M Y, h:i A') }} · opening cash ₹{{ number_format((float) $openShift->opening_cash, 2) }}</p>
                <form method="POST" action="{{ route('billing.shifts.close', $openShift) }}" class="mt-3 space-y-2">
                    @csrf
                    <input type="number" step="0.01" min="0" name="closing_cash_counted" required placeholder="Counted cash ₹">
                    <input name="notes" placeholder="Notes (optional)">
                    <button class="btn btn-primary btn-sm w-full">Close shift</button>
                </form>
            @else
                <form method="POST" action="{{ route('billing.shifts.open') }}" class="space-y-2">
                    @csrf
                    <input type="number" step="0.01" min="0" name="opening_cash" required placeholder="Opening cash ₹">
                    <button class="btn btn-primary btn-sm w-full">Open shift</button>
                </form>
            @endif
            <a href="{{ route('billing.shifts') }}" class="mt-3 inline-block text-sm font-semibold text-teal-700">All shift reports →</a>
        </div>
        <div class="card p-5 lg:col-span-2">
            <h3 class="mb-2 font-bold">Recent invoices</h3>
            <ul class="divide-y divide-gray-100 text-sm">
                @forelse ($recentInvoices as $inv)
                    <li class="flex items-center gap-2 py-2"><a class="font-semibold text-teal-700" href="{{ route('invoices.show', $inv) }}">{{ $inv->invoice_number }}</a><span class="text-gray-400">{{ str_replace('_', ' ', $inv->invoice_type) }}</span><span>{{ $inv->customer_name }}</span><span class="ml-auto font-semibold">₹{{ number_format((float) $inv->grand_total, 2) }}</span></li>
                @empty
                    <li class="py-3 text-gray-500">No invoices yet.</li>
                @endforelse
            </ul>
            <a href="{{ route('invoices.index') }}" class="mt-2 inline-block text-sm font-semibold text-teal-700">All invoices →</a>
            · <a href="{{ route('billing.payments') }}" class="text-sm font-semibold text-teal-700">All payments →</a>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="border-b border-gray-100 px-5 py-3 font-bold">Open folios</div>
        <div class="overflow-x-auto"><table class="w-full">
            <thead class="bg-gray-50"><tr><th class="table-th">Folio</th><th class="table-th">Reservation</th><th class="table-th">Charges</th><th class="table-th">Paid</th><th class="table-th">Balance</th><th class="table-th text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($openFolios as $folio)
                <tr>
                    <td class="table-td font-semibold">{{ $folio->folio_number }}</td>
                    <td class="table-td">{{ $folio->reservation_id ? '#'.$folio->reservation_id : '—' }}</td>
                    <td class="table-td">₹{{ number_format($folio->items->sum('amount'), 2) }}</td>
                    <td class="table-td">₹{{ number_format($folio->payments->where('status', 'success')->sum('amount'), 2) }}</td>
                    <td class="table-td font-semibold">₹{{ number_format((float) $folio->balance_amount, 2) }}</td>
                    <td class="table-td text-right"><a href="{{ route('billing.folio', $folio) }}" class="btn btn-primary btn-sm">Open folio</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="table-td py-8 text-center text-gray-500">No open folios.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-gray-100 px-4 py-3">{{ $openFolios->links() }}</div>
    </div>
@endsection
