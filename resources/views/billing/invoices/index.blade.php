@extends('layouts.app', ['title' => 'Invoices'])
@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-2">
        <form method="GET" class="flex flex-1 gap-2">
            <input name="search" value="{{ request('search') }}" placeholder="Invoice number…" class="max-w-[240px]">
            <select name="type" class="max-w-[200px]"><option value="">All types</option>
                @foreach (\App\Modules\Billing\Models\Invoice::TYPES as $t)<option value="{{ $t }}" @selected(request('type') === $t)>{{ str_replace('_', ' ', $t) }}</option>@endforeach</select>
            <button class="btn btn-secondary">Filter</button>
        </form>
    </div>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="w-full">
            <thead class="bg-gray-50"><tr><th class="table-th">Number</th><th class="table-th">Type</th><th class="table-th">Customer</th><th class="table-th">Date</th><th class="table-th">Taxable</th><th class="table-th">Tax</th><th class="table-th">Total</th><th class="table-th">Status</th><th class="table-th text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($invoices as $inv)
                <tr>
                    <td class="table-td"><a class="font-semibold text-teal-700" href="{{ route('invoices.show', $inv) }}">{{ $inv->invoice_number }}</a></td>
                    <td class="table-td">{{ str_replace('_', ' ', $inv->invoice_type) }}</td>
                    <td class="table-td">{{ $inv->customer_name }}</td>
                    <td class="table-td">{{ $inv->invoice_date->format('d M Y') }}</td>
                    <td class="table-td">₹{{ number_format((float) $inv->taxable_amount, 2) }}</td>
                    <td class="table-td">₹{{ number_format((float) $inv->total_tax, 2) }}</td>
                    <td class="table-td font-semibold">₹{{ number_format((float) $inv->grand_total, 2) }}</td>
                    <td class="table-td"><span class="badge bg-teal-100 text-teal-800">{{ $inv->status }}</span></td>
                    <td class="table-td whitespace-nowrap text-right"><a href="{{ route('invoices.pdf', $inv) }}" class="btn btn-secondary btn-sm">PDF</a> <a href="{{ route('invoices.show', $inv) }}" class="btn btn-secondary btn-sm">View</a></td>
                </tr>
            @empty
                <tr><td colspan="9" class="table-td py-8 text-center text-gray-500">No invoices yet. Generate one from a folio.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-gray-100 px-4 py-3">{{ $invoices->links() }}</div>
    </div>
@endsection
