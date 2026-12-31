@extends('layouts.app', ['title' => 'Payments'])
@section('content')
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="w-full">
            <thead class="bg-gray-50"><tr><th class="table-th">Payment</th><th class="table-th">Folio</th><th class="table-th">Method</th><th class="table-th">Amount</th><th class="table-th">Refunded</th><th class="table-th">Status</th><th class="table-th">Date</th><th class="table-th text-right">Refund</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($payments as $p)
                <tr>
                    <td class="table-td font-semibold">{{ $p->payment_number }}</td>
                    <td class="table-td">@if ($p->folio)<a class="text-teal-700" href="{{ route('billing.folio', $p->folio) }}">{{ $p->folio->folio_number }}</a>@else — @endif</td>
                    <td class="table-td">{{ str_replace('_', ' ', $p->payment_method) }}<span class="block text-xs text-gray-400">{{ $p->reference }}</span></td>
                    <td class="table-td">₹{{ number_format((float) $p->amount, 2) }}</td>
                    <td class="table-td">₹{{ number_format($p->refunded_amount, 2) }}</td>
                    <td class="table-td"><span class="badge {{ $p->status === 'success' ? 'bg-teal-100 text-teal-800' : 'bg-gray-100 text-gray-600' }}">{{ $p->status }}</span></td>
                    <td class="table-td">{{ $p->created_at->format('d M Y, h:i A') }}</td>
                    <td class="table-td text-right">
                        @if (auth()->user()->hasPermission('refunds.approve') && $p->status === 'success' && $p->refunded_amount < $p->amount)
                            <form method="POST" action="{{ route('billing.refund', $p) }}" class="flex items-center justify-end gap-1" onsubmit="return confirm('Process refund?')">@csrf
                                <input type="number" step="0.01" name="amount" value="{{ round((float) $p->amount - $p->refunded_amount, 2) }}" min="0.01" class="w-24">
                                <select name="refund_method" class="w-32">@foreach (\App\Modules\Billing\Models\Payment::METHODS as $m)<option value="{{ $m }}" @selected($p->payment_method === $m)>{{ str_replace('_', ' ', $m) }}</option>@endforeach</select>
                                <button class="btn btn-danger btn-sm">Refund</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="table-td py-8 text-center text-gray-500">No payments recorded.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-gray-100 px-4 py-3">{{ $payments->links() }}</div>
    </div>
@endsection
