@extends('layouts.app', ['title' => 'Restaurant orders'])
@section('content')
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <form method="GET" class="flex flex-1 gap-2">
            <select name="status" class="max-w-[200px]"><option value="">All statuses</option>
                @foreach (\App\Modules\Restaurants\Models\RestaurantOrder::STATUSES as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select>
            <input type="date" name="date" value="{{ request('date') }}" class="max-w-[170px]">
            <button class="btn btn-secondary">Filter</button>
        </form>
        <a href="{{ route('restaurant.index') }}" class="btn btn-primary">+ New order (POS)</a>
    </div>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="w-full">
            <thead class="bg-gray-50"><tr><th class="table-th">Order</th><th class="table-th">Outlet / table</th><th class="table-th">Type</th><th class="table-th">Status</th><th class="table-th">Payment</th><th class="table-th">Total</th><th class="table-th text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($orders as $order)
                <tr>
                    <td class="table-td"><a class="font-semibold text-teal-700" href="{{ route('restaurant.orders.show', $order) }}">{{ $order->order_number }}</a><span class="block text-xs text-gray-400">{{ $order->created_at->format('d M, h:i A') }}</span></td>
                    <td class="table-td">{{ $order->outlet?->name }}<span class="block text-xs text-gray-400">{{ $order->table?->name ?? $order->customer_name }}</span></td>
                    <td class="table-td">{{ str_replace('_', ' ', $order->order_type) }}</td>
                    <td class="table-td"><span class="badge bg-amber-100 text-amber-800">{{ $order->status }}</span></td>
                    <td class="table-td">{{ $order->payment_status }}</td>
                    <td class="table-td font-semibold">₹{{ number_format((float) $order->total_amount, 2) }}</td>
                    <td class="table-td whitespace-nowrap text-right"><a href="{{ route('restaurant.kot', $order) }}" class="btn btn-secondary btn-sm">KOT</a> <a href="{{ route('restaurant.orders.show', $order) }}" class="btn btn-secondary btn-sm">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="table-td py-8 text-center text-gray-500">No orders found.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-gray-100 px-4 py-3">{{ $orders->links() }}</div>
    </div>
@endsection
