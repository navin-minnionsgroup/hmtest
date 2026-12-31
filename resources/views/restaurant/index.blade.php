@extends('layouts.app', ['title' => 'Restaurant POS'])
@section('content')
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('restaurant.orders') }}" class="btn btn-secondary">All orders / KOT board</a>
        <a href="{{ route('restaurant.menu') }}" class="btn btn-secondary">Menu &amp; tables</a>
        <span class="text-sm text-gray-500">{{ $outlet?->name ?? 'No outlet configured' }}</span>
    </div>

    @if (! $outlet)
        <div class="card p-8 text-center text-sm text-gray-500">No restaurant outlet yet for this property. <a class="font-semibold text-teal-700" href="{{ route('restaurant.menu') }}">Create one</a>.</div>
    @else
    <div class="grid gap-4 lg:grid-cols-3" x-data="{
        cart: [],
        orderType: 'dine_in',
        add(item) { const line = this.cart.find(l => l.id === item.id); if (line) { line.qty++; } else { this.cart.push({id: item.id, name: item.name, price: item.price, tax: item.tax, qty: 1}); } },
        subtotal() { return this.cart.reduce((s, l) => s + l.qty * l.price, 0); },
        tax() { return this.cart.reduce((s, l) => s + l.qty * l.price * (l.tax || 0) / 100, 0); },
        total() { return this.subtotal() + this.tax(); }
    }">
        <div class="lg:col-span-2">
            @foreach ($categories as $category)
                <h3 class="mb-2 mt-4 font-bold first:mt-0">{{ $category->name }}</h3>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @foreach ($items->where('menu_category_id', $category->id) as $item)
                        <button type="button" @click="add({id: {{ $item->id }}, name: @js($item->name), price: {{ $item->price }}, tax: {{ $item->tax_percent ?? $outlet->default_tax_percent ?? 0 }}})"
                                class="card p-3 text-left hover:border-teal-400">
                            <span class="text-sm font-semibold">{{ $item->name }}</span>
                            <span class="block text-xs text-gray-400">{{ $item->is_veg ? 'Veg' : 'Non-veg' }} · ₹{{ number_format((float) $item->price, 2) }}</span>
                        </button>
                    @endforeach
                </div>
            @endforeach
            @if ($items->whereNull('menu_category_id')->isNotEmpty())
                <h3 class="mb-2 mt-4 font-bold">Other items</h3>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @foreach ($items->whereNull('menu_category_id') as $item)
                        <button type="button" @click="add({id: {{ $item->id }}, name: @js($item->name), price: {{ $item->price }}, tax: {{ $item->tax_percent ?? 0 }}})" class="card p-3 text-left hover:border-teal-400">
                            <span class="text-sm font-semibold">{{ $item->name }}</span><span class="block text-xs text-gray-400">₹{{ number_format((float) $item->price, 2) }}</span>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <form method="POST" action="{{ route('restaurant.orders.store') }}" class="card h-fit p-4">
            @csrf
            <input type="hidden" name="outlet_id" value="{{ $outlet->id }}">
            <p class="mb-3 font-bold">New order — {{ $outlet->name }}</p>
            <div class="space-y-3">
                <div><label>Order type</label><select name="order_type" x-model="orderType">
                    <option value="dine_in">Dine-in (table)</option>
                    <option value="takeaway">Takeaway</option>
                    @if (auth()->user()->hasPermission('restaurant.post_to_room'))<option value="room_charge">Post to guestroom</option>@endif
                </select></div>
                <div x-show="orderType === 'dine_in'"><label>Table</label><select name="restaurant_table_id">
                    <option value="">—</option>@foreach ($tables as $table)<option value="{{ $table->id }}">{{ $table->name }} (seats {{ $table->capacity }})</option>@endforeach
                </select></div>
                <div x-show="orderType === 'room_charge'" x-cloak><label>Checked-in guest</label><select name="reservation_id">
                    <option value="">Select checked-in reservation…</option>
                    @foreach ($checkedIn as $r)<option value="{{ $r->id }}">{{ $r->reservation_number }} — {{ $r->guest?->full_name }}</option>@endforeach
                </select></div>
                <div><label>Customer name (walk-in/takeaway)</label><input name="customer_name"></div>
                <div><label>Discount ₹</label><input type="number" step="0.01" min="0" name="discount_amount" value="0"></div>
                <div><label>Kitchen notes</label><input name="notes" placeholder="Less spicy…"></div>
            </div>

            <div class="mt-4 border-t border-gray-100 pt-3">
                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-400">Cart</p>
                <p x-show="cart.length === 0" class="text-sm text-gray-400">Tap menu items to add.</p>
                <template x-for="(line, i) in cart" :key="line.id">
                    <div class="mb-1.5 flex items-center gap-2 text-sm">
                        <input type="hidden" :name="`lines[${i}][menu_item_id]`" :value="line.id">
                        <span class="flex-1" x-text="line.name"></span>
                        <button type="button" class="btn btn-secondary btn-sm" @click="line.qty = Math.max(1, line.qty - 1)">−</button>
                        <input type="number" step="0.01" min="0.01" class="w-16 text-center" :name="`lines[${i}][quantity]`" x-model.number="line.qty">
                        <button type="button" class="btn btn-secondary btn-sm" @click="line.qty++">+</button>
                        <span class="w-20 text-right" x-text="'₹' + (line.qty * line.price * (1 + (line.tax||0)/100)).toFixed(2)"></span>
                        <button type="button" class="text-red-500" @click="cart.splice(i, 1)">✕</button>
                    </div>
                </template>
                <dl class="mt-2 space-y-0.5 text-sm">
                    <div class="flex justify-between"><dt class="text-gray-400">Subtotal</dt><dd x-text="'₹' + subtotal().toFixed(2)"></dd></div>
                    <div class="flex justify-between"><dt class="text-gray-400">Tax</dt><dd x-text="'₹' + tax().toFixed(2)"></dd></div>
                    <div class="flex justify-between border-t border-gray-100 pt-1 font-bold"><dt>Total</dt><dd x-text="'₹' + total().toFixed(2)"></dd></div>
                </dl>
            </div>
            <button class="btn btn-primary mt-3 w-full" :disabled="cart.length === 0">Place order / send KOT</button>
        </form>
    </div>

    @if ($openOrders->isNotEmpty())
        <div class="card mt-4 overflow-hidden">
            <div class="border-b border-gray-100 px-5 py-3 font-bold">Open orders</div>
            <ul class="divide-y divide-gray-100">
                @foreach ($openOrders as $order)
                    <li class="flex flex-wrap items-center gap-2 px-5 py-3 text-sm">
                        <a class="font-semibold text-teal-700" href="{{ route('restaurant.orders.show', $order) }}">{{ $order->order_number }}</a>
                        <span>{{ $order->table?->name ?? $order->customer_name ?? $order->order_type }}</span>
                        <span class="badge bg-amber-100 text-amber-800">{{ $order->status }}</span>
                        <span class="ml-auto font-semibold">₹{{ number_format((float) $order->total_amount, 2) }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
    @endif
@endsection
