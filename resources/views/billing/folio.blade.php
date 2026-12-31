@extends('layouts.app', ['title' => 'Folio '.$folio->folio_number])
@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <div class="flex-1">
            <h2 class="text-xl font-bold">{{ $folio->folio_number }} <span class="badge ml-2 {{ $folio->status === 'closed' ? 'bg-gray-100 text-gray-600' : 'bg-teal-100 text-teal-800' }}">{{ $folio->status }}</span></h2>
            <p class="text-sm text-gray-500">Balance due: <strong>₹{{ number_format((float) $folio->balance_amount, 2) }}</strong>
                @if ($folio->reservation_id)· <a class="font-semibold text-teal-700" href="{{ route('reservations.show', $folio->reservation_id) }}">View reservation</a>@endif</p>
        </div>
        <a href="{{ route('billing.index') }}" class="btn btn-secondary">← Billing</a>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card overflow-hidden lg:col-span-2">
            <div class="border-b border-gray-100 px-5 py-3 font-bold">Charges</div>
            <div class="overflow-x-auto"><table class="w-full">
                <thead class="bg-gray-50"><tr><th class="table-th">Description</th><th class="table-th">Qty</th><th class="table-th">Unit (ex-tax)</th><th class="table-th">Tax</th><th class="table-th">Amount</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                @forelse ($folio->items as $item)
                    <tr><td class="table-td">{{ $item->description }}<span class="block text-xs text-gray-400">{{ str_replace('_', ' ', $item->item_type) }}</span></td>
                        <td class="table-td">{{ $item->quantity }}</td><td class="table-td">₹{{ number_format((float) $item->unit_amount, 2) }}</td>
                        <td class="table-td">₹{{ number_format((float) $item->tax_amount, 2) }}</td>
                        <td class="table-td font-semibold">₹{{ number_format((float) $item->amount, 2) }}</td></tr>
                @empty
                    <tr><td colspan="5" class="table-td text-gray-500">No charges yet.</td></tr>
                @endforelse
                </tbody>
            </table></div>

            @if ($folio->status === 'open' && auth()->user()->hasPermission('billing.view'))
                <form method="POST" action="{{ route('billing.charges.store', $folio) }}" class="grid gap-2 border-t border-gray-100 p-4 sm:grid-cols-5">
                    @csrf
                    <select name="item_type">@foreach (['room_charge', 'food_charge', 'restaurant_charge', 'laundry', 'minibar', 'transport', 'extra_bed', 'service', 'other'] as $t)<option value="{{ $t }}">{{ str_replace('_', ' ', $t) }}</option>@endforeach</select>
                    <input name="description" required placeholder="Description" class="sm:col-span-2">
                    <input type="number" step="0.01" name="quantity" value="1" min="0.01" placeholder="Qty">
                    <input type="number" step="0.01" name="unit_amount" required min="0" placeholder="Unit ₹ (ex-tax)">
                    <button class="btn btn-primary btn-sm sm:col-span-5">Add charge (GST applied from configured rules)</button>
                </form>
            @endif

            <div class="border-t border-gray-100 px-5 py-3 font-bold">Ledger (immutable)</div>
            <ul class="max-h-64 space-y-1 overflow-y-auto px-5 pb-4 text-sm text-gray-600">
                @forelse ($folio->ledger as $entry)
                    <li>{{ $entry->transaction_number }} · {{ str_replace('_', ' ', $entry->transaction_type) }} · <span class="{{ $entry->amount < 0 ? 'text-teal-700' : '' }}">₹{{ number_format((float) $entry->amount, 2) }}</span> <span class="text-gray-400">{{ $entry->transaction_date->format('d M, h:i A') }} · {{ $entry->reference }}</span></li>
                @empty
                    <li class="text-gray-500">No ledger entries.</li>
                @endforelse
            </ul>
        </div>

        <div class="space-y-4">
            <div class="card p-5">
                <h3 class="mb-3 font-bold">Payments &amp; refunds</h3>
                <ul class="space-y-2 text-sm">
                    @forelse ($payments as $p)
                        <li class="rounded-lg bg-gray-50 px-3 py-2">
                            <span class="font-medium">{{ $p->payment_number }}</span> · {{ $p->payment_method }} · ₹{{ number_format((float) $p->amount, 2) }}
                            <span class="block text-xs text-gray-400">{{ $p->status }} · {{ $p->created_at->format('d M Y, h:i A') }} · Ref: {{ $p->reference ?: '—' }} · Refunded ₹{{ number_format($p->refunded_amount, 2) }}</span>
                            @if (auth()->user()->hasPermission('refunds.approve') && $p->status === 'success' && $p->refunded_amount < $p->amount)
                                <form method="POST" action="{{ route('billing.refund', $p) }}" class="mt-2 flex flex-wrap gap-1" onsubmit="return confirm('Process this refund? Refunds require refunds.approve permission and are ledger-recorded.')">
                                    @csrf
                                    <input type="number" step="0.01" name="amount" value="{{ round((float) $p->amount - $p->refunded_amount, 2) }}" min="0.01" max="{{ (float) $p->amount - $p->refunded_amount }}" class="w-28">
                                    <select name="refund_method" class="w-32">@foreach (\App\Modules\Billing\Models\Payment::METHODS as $m)<option value="{{ $m }}" @selected($p->payment_method === $m)>{{ str_replace('_', ' ', $m) }}</option>@endforeach</select>
                                    <input name="reason" placeholder="Reason" class="w-32">
                                    <button class="btn btn-danger btn-sm">Refund</button>
                                </form>
                            @endif
                            @if (auth()->user()->hasPermission('invoices.generate'))
                                <form method="POST" action="{{ route('billing.advance-receipt', $p) }}" class="mt-1"><input type="hidden" name="x" value="1">@csrf<button class="text-xs font-semibold text-teal-700">Generate advance receipt</button></form>
                            @endif
                        </li>
                    @empty
                        <li class="text-gray-500">No payments recorded.</li>
                    @endforelse
                </ul>
                @if ($folio->status === 'open' && auth()->user()->hasPermission('payments.record'))
                    <form method="POST" action="{{ route('billing.payments.store', $folio) }}" class="mt-4 space-y-2 border-t border-gray-100 pt-4">
                        @csrf
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Record payment</p>
                        <input type="number" step="0.01" name="amount" required min="0.01" max="{{ max(0, (float) $folio->balance_amount) }}" placeholder="Amount ₹">
                        <select name="payment_method">@foreach (\App\Modules\Billing\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ str_replace('_', ' ', $m) }}</option>@endforeach</select>
                        <input name="reference" placeholder="UPI/ref no. (optional)">
                        <button class="btn btn-primary btn-sm w-full">Record payment</button>
                    </form>
                @endif
            </div>

            <div class="card p-5">
                <h3 class="mb-3 font-bold">Invoices</h3>
                @forelse ($folio->invoices as $inv)
                    <p class="text-sm"><a class="font-semibold text-teal-700" href="{{ route('invoices.show', $inv) }}">{{ $inv->invoice_number }}</a> · ₹{{ number_format((float) $inv->grand_total, 2) }} · {{ $inv->status }}</p>
                @empty
                    <p class="text-sm text-gray-500">No invoice generated for this folio yet.</p>
                @endforelse
                @if ($folio->status === 'open' && auth()->user()->hasPermission('invoices.generate'))
                    <form method="POST" action="{{ route('billing.invoice.generate', $folio) }}" class="mt-3" onsubmit="return confirm('Generate the tax invoice for this folio?')">
                        @csrf<button class="btn btn-primary btn-sm w-full">Generate GST invoice</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
