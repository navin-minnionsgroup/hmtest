@extends('layouts.app', ['title' => 'Lost & found'])
@section('content')
    <div class="mb-4 flex items-center gap-2">
        <form method="GET" class="flex flex-1 gap-2">
            <select name="status" class="max-w-[200px]"><option value="">All statuses</option>@foreach (['stored', 'returned', 'disposed'] as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select>
            <button class="btn btn-secondary">Filter</button>
        </form>
        <a href="{{ route('housekeeping.index') }}" class="btn btn-secondary">← Housekeeping board</a>
    </div>

    <form method="POST" action="{{ route('housekeeping.lostfound.store') }}" class="card mb-4 grid gap-3 p-4 sm:grid-cols-3">
        @csrf
        <div><label>Item *</label><input name="item_name" required placeholder="Phone charger (black)"></div>
        <div><label>Room</label><select name="room_id"><option value="">—</option>@foreach ($rooms as $room)<option value="{{ $room->id }}">{{ $room->room_number }}</option>@endforeach</select></div>
        <div><label>Found location</label><input name="found_location" placeholder="Room drawer / lobby"></div>
        <div><label>Description</label><input name="description"></div>
        <div><label>Found by</label><input name="found_by"></div>
        <div><label>Found at</label><input type="datetime-local" name="found_at"></div>
        <button class="btn btn-primary sm:col-span-3">Record item</button>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="w-full">
            <thead class="bg-gray-50"><tr><th class="table-th">Item</th><th class="table-th">Found</th><th class="table-th">Status</th><th class="table-th">Handed to</th><th class="table-th text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($items as $item)
                <tr>
                    <td class="table-td"><span class="font-semibold">{{ $item->item_name }}</span><span class="block text-xs text-gray-400">{{ $item->description }}</span></td>
                    <td class="table-td">{{ $item->found_at->format('d M Y') }}<span class="block text-xs text-gray-400">Room {{ $item->room?->room_number ?: '—' }} · {{ $item->found_location }} · by {{ $item->found_by }}</span></td>
                    <td class="table-td"><span class="badge {{ $item->status === 'returned' ? 'bg-teal-100 text-teal-800' : 'bg-amber-100 text-amber-800' }}">{{ $item->status }}</span></td>
                    <td class="table-td">{{ $item->handed_to ?: '—' }}</td>
                    <td class="table-td text-right">
                        <form method="POST" action="{{ route('housekeeping.lostfound.update', $item) }}" class="flex items-center justify-end gap-1">@csrf @method('PUT')
                            <input name="handed_to" value="{{ $item->handed_to }}" placeholder="Guest name" class="w-32">
                            <select name="status" class="w-32">@foreach (['stored', 'returned', 'disposed'] as $s)<option @selected($item->status === $s)>{{ $s }}</option>@endforeach</select>
                            <button class="btn btn-primary btn-sm">Save</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="table-td py-8 text-center text-gray-500">Nothing recorded in lost &amp; found.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-gray-100 px-4 py-3">{{ $items->links() }}</div>
    </div>
@endsection
