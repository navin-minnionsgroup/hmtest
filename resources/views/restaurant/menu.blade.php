@extends('layouts.app', ['title' => 'Menu & outlets'])
@section('content')
    <div class="mb-4 flex justify-end gap-2"><a href="{{ route('restaurant.index') }}" class="btn btn-primary">Open POS</a></div>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="space-y-4">
            <form method="POST" action="{{ route('restaurant.outlets.store') }}" class="card space-y-2 p-4">
                @csrf<p class="font-bold">New outlet</p>
                <input name="name" required placeholder="Outlet name">
                <select name="outlet_type"><option value="restaurant">Restaurant</option><option value="bar">Bar</option><option value="cafe">Café</option><option value="room_service">Room service</option></select>
                <input type="number" step="0.01" name="default_tax_percent" value="5" placeholder="Default tax %">
                <button class="btn btn-primary btn-sm w-full">Create outlet</button>
            </form>
            <div class="card p-4">
                <p class="mb-2 font-bold">Outlets</p>
                @foreach ($outlets as $outlet)<p class="text-sm">{{ $outlet->name }} <span class="text-gray-400">({{ $outlet->menu_items_count }} items · {{ $outlet->tables_count }} tables)</span></p>@endforeach
            </div>
            <form method="POST" action="{{ route('restaurant.tables.store') }}" class="card space-y-2 p-4">
                @csrf<p class="font-bold">New table</p>
                <select name="outlet_id" required>@foreach ($outlets as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select>
                <input name="name" required placeholder="Table name (T5)">
                <input type="number" name="capacity" value="4" min="1" placeholder="Seats">
                <button class="btn btn-primary btn-sm w-full">Add table</button>
            </form>
            <form method="POST" action="{{ route('restaurant.categories.store') }}" class="card space-y-2 p-4">
                @csrf<p class="font-bold">New menu category</p>
                <select name="outlet_id"><option value="">All outlets</option>@foreach ($outlets as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select>
                <input name="name" required placeholder="Category name">
                <button class="btn btn-primary btn-sm w-full">Add category</button>
            </form>
        </div>

        <div class="lg:col-span-2 space-y-4">
            <form method="POST" action="{{ route('restaurant.items.store') }}" class="card grid gap-2 p-4 sm:grid-cols-4">
                @csrf<p class="font-bold sm:col-span-4">New menu item</p>
                <select name="outlet_id" required>@foreach ($outlets as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select>
                <select name="menu_category_id"><option value="">No category</option>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                <input name="name" required placeholder="Item name" class="sm:col-span-2">
                <input type="number" step="0.01" name="price" required placeholder="Price ₹">
                <input type="number" step="0.01" name="tax_percent" placeholder="Tax % (blank = outlet default)">
                <select name="item_type"><option value="food">Food</option><option value="beverage">Beverage</option></select>
                <label class="flex items-center gap-2 text-sm normal-case tracking-normal text-gray-800"><input type="checkbox" name="is_veg" value="1" checked class="w-auto"> Veg</label>
                <button class="btn btn-primary btn-sm sm:col-span-4">Add item</button>
            </form>

            <div class="card overflow-hidden">
                <div class="overflow-x-auto"><table class="w-full">
                    <thead class="bg-gray-50"><tr><th class="table-th">Item</th><th class="table-th">Category</th><th class="table-th">Price</th><th class="table-th">Tax %</th><th class="table-th">Available</th><th class="table-th text-right">Save</th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                    @forelse ($items as $item)
                        <tr><td class="table-td"><form method="POST" action="{{ route('restaurant.items.update', $item) }}" class="flex items-center gap-2">@csrf @method('PUT')
                            <input name="name" value="{{ $item->name }}" class="w-44"></td>
                            <td class="table-td">{{ $item->category?->name }}<span class="block text-xs text-gray-400">{{ $item->outlet?->name }}</span></td>
                            <td class="table-td"><input type="number" step="0.01" name="price" value="{{ $item->price }}" class="w-24"></td>
                            <td class="table-td"><input type="number" step="0.01" name="tax_percent" value="{{ $item->tax_percent }}" class="w-20"></td>
                            <td class="table-td"><label class="flex items-center gap-1.5 text-sm"><input type="checkbox" name="is_available" value="1" class="w-auto" @checked($item->is_available)> Yes</label></td>
                            <td class="table-td text-right"><button class="btn btn-primary btn-sm">Save</button></form></td></tr>
                    @empty
                        <tr><td colspan="6" class="table-td text-gray-500">No menu items yet.</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
                <div class="border-t border-gray-100 px-4 py-3">{{ $items->links() }}</div>
            </div>

            @if ($tables->isNotEmpty())
                <div class="card p-4"><p class="mb-2 font-bold">Tables</p>
                    <div class="flex flex-wrap gap-1.5">@foreach ($tables as $t)<span class="badge bg-gray-100 text-gray-700">{{ $t->outlet?->name }} · {{ $t->name }} ({{ $t->capacity }})</span>@endforeach</div>
                </div>
            @endif
        </div>
    </div>
@endsection
