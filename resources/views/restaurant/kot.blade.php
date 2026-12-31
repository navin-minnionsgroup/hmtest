@extends('layouts.app', ['title' => 'KOT '.$order->order_number])
@section('content')
    <div class="card mx-auto max-w-md p-6">
        <div class="mb-3 flex items-center justify-between print:hidden">
            <a href="{{ route('restaurant.orders.show', $order) }}" class="btn btn-secondary btn-sm">← Order</a>
            <button onclick="window.print()" class="btn btn-primary btn-sm">Print KOT</button>
        </div>
        <h2 class="text-center text-xl font-bold">KITCHEN ORDER TICKET</h2>
        <p class="mt-1 text-center text-sm">{{ $order->outlet?->name }} · {{ $order->order_number }}</p>
        <p class="text-center text-sm text-gray-500">{{ $order->created_at->format('d M Y, h:i A') }} · {{ strtoupper(str_replace('_', ' ', $order->order_type)) }} @if ($order->table)· Table {{ $order->table->name }}@endif</p>
        <hr class="my-4 border-dashed">
        <table class="w-full text-sm">
            @foreach ($order->items as $item)
                <tr><td class="py-1 font-bold">{{ $item->quantity }} ×</td><td class="py-1">{{ $item->item_name }}</td></tr>
            @endforeach
        </table>
        @if ($order->notes)<hr class="my-3 border-dashed"><p class="text-sm"><strong>Notes:</strong> {{ $order->notes }}</p>@endif
    </div>
@endsection
