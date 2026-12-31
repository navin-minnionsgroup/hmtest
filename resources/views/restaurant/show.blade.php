@extends('layouts.app', ['title' => $order->order_number])
@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-2">
        <div class="flex-1">
            <h2 class="text-xl font-bold">{{ $order->order_number }} <span class="badge ml-2 bg-amber-100 text-amber-800">{{ $order->status }}</span> <span class="badge bg-teal-100 text-teal-800">{{ $order->payment_status }}</span></h2>
            <p class="text-sm text-gray-500">{{ $order->outlet?->name }} · {{ str_replace('_', ' ', $order->order_type) }} @if ($order->table)· Table {{ $order->table->name }}@endif @if ($order->reservation)· <a class="text-teal-700" href="{{ route('reservations.show', $order->reservation) }}">{{ $order->reservation->reservation_number }}</a>@endif</p>
        </div>
        <a href="{{ route('restaurant.kot', $order) }}" target="_blank" class="btn btn-secondary">Print KOT</a>
        <a href="{{ route('restaurant.orders') }}" class="btn btn-secondary">← Orders</a>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card overflow-hidden lg:col-span-2">
            <div class="border-b border-gray-100 px-5 py-3 font-bold">Items</div>
            <table class="w-full">
                <thead class="bg-gray-50"><tr><th class="table-th">Item</th><th class="table-th">Qty</th><th class="table-th">Unit</th><th class="table-th">Tax %</th><th class="table-th">Amount</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                @foreach ($order->items as $item)
                    <tr><td class="table-td">{{ $item->item_name }}</td><td class="table-td">{{ $item->quantity }}</td><td class="table-td">₹{{ number_format((float) $item->unit_price, 2) }}</td><td class="table-td">{{ $item->tax_percent }}%</td><td class="table-td font-semibold">₹{{ number_format((float) $item->amount, 2) }}</td></tr>
                @endforeach
                </tbody>
            </table>
            <dl class="space-y-1 border-t border-gray-100 p-5 text-sm">
                <div class="flex justify-between"><dt class="text-gray-400">Subtotal</dt><dd>₹{{ number_format((float) $order->subtotal, 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">Tax</dt><dd>₹{{ number_format((float) $order->tax_amount, 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">Discount</dt><dd>− ₹{{ number_format((float) $order->discount_amount, 2) }}</dd></div>
                <div class="flex justify-between border-t border-gray-100 pt-2 text-base font-bold"><dt>Total</dt><dd>₹{{ number_format((float) $order->total_amount, 2) }}</dd></div>
            </dl>
            @if ($order->notes)<p class="px-5 pb-4 text-sm text-gray-500">Kitchen notes: {{ $order->notes }}</p>@endif
        </div>

        <div class="space-y-4">
            <div class="card p-5">
                <h3 class="mb-3 font-bold">Kitchen / billing actions</h3>
                <div class="flex flex-wrap gap-2">
                    @if ($order->status === 'pending')<form method="POST" action="{{ route('restaurant.orders.status', $order) }}">@csrf<input type="hidden" name="status" value="preparing"><button class="btn btn-primary btn-sm">Start preparing</button></form>@endif
                    @if ($order->status === 'preparing')<form method="POST" action="{{ route('restaurant.orders.status', $order) }}">@csrf<input type="hidden" name="status" value="served"><button class="btn btn-primary btn-sm">Mark served</button></form>@endif
                    @if($order->status === 'pending' || $order->status === 'preparing')<form method="POST" action="{{ route('restaurant.orders.status', $order) }}" onsubmit="return confirm('Cancel this order?')">@csrf<input type="hidden" name="status" value="cancelled"><button class="btn btn-danger btn-sm">Cancel order</button></form>@endif
                    @if ($order->status === 'served' && $order->order_type !== 'room_charge')
                        <form method="POST" action="{{ route('restaurant.orders.settle', $order) }}" class="flex w-full gap-1.5">
                            @csrf<select name="payment_method" class="flex-1">@foreach (\App\Modules\Billing\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ str_replace('_', ' ', $m) }}</option>@endforeach</select>
                            <button class="btn btn-primary btn-sm">Bill &amp; settle</button>
                        </form>
                    @endif
                    @if ($order->status === 'served' && $order->order_type !== 'room_charge')
                        <form method="POST" action="{{ route('restaurant.orders.status', $order) }}">@csrf<input type="hidden" name="status" value="billed"><button class="btn btn-secondary btn-sm">Mark billed only</button></form>
                    @endif
                </div>
                @if ($order->order_type === 'room_charge')
                    <p class="mt-3 text-sm text-teal-700">Posted to room folio @if ($order->folio)· <a class="font-semibold" href="{{ route('billing.folio', $order->folio) }}">{{ $order->folio->folio_number }}</a>@endif — settled at check-out.</p>
                @endif
            </div>
        </div>
    </div>
@endsection
