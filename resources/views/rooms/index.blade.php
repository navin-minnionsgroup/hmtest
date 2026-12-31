@extends('layouts.app', ['title' => 'Rooms'])
@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-2">
        <form method="GET" class="flex flex-wrap flex-1 gap-2">
            <input type="hidden" name="view" value="{{ $view }}">
            <input name="search" value="{{ request('search') }}" placeholder="Room number…" class="max-w-[180px]">
            <select name="room_type_id" class="max-w-[200px]"><option value="">All types</option>@foreach ($types as $t)<option value="{{ $t->id }}" @selected(request('room_type_id') == $t->id)>{{ $t->name }}</option>@endforeach</select>
            <select name="floor" class="max-w-[140px]"><option value="">All floors</option>@foreach ($floors as $f)<option @selected(request('floor') === (string) $f)>{{ $f }}</option>@endforeach</select>
            <select name="occupancy_status" class="max-w-[180px]"><option value="">Occupancy: any</option>@foreach (\App\Modules\Rooms\Models\Room::OCCUPANCY_STATUSES as $s)<option @selected(request('occupancy_status') === $s)>{{ $s }}</option>@endforeach</select>
            <select name="housekeeping_status" class="max-w-[180px]"><option value="">Housekeeping: any</option>@foreach (\App\Modules\Rooms\Models\Room::HOUSEKEEPING_STATUSES as $s)<option @selected(request('housekeeping_status') === $s)>{{ $s }}</option>@endforeach</select>
            <button class="btn btn-secondary">Filter</button>
        </form>
        <a href="{{ route('rooms.index', ['view' => 'list']) }}" class="btn btn-sm {{ $view === 'list' ? 'btn-primary' : 'btn-secondary' }}">List</a>
        <a href="{{ route('rooms.index', ['view' => 'grid']) }}" class="btn btn-sm {{ $view === 'grid' ? 'btn-primary' : 'btn-secondary' }}">Grid board</a>
        @if (auth()->user()->hasPermission('rooms.manage'))<a href="{{ route('rooms.create') }}" class="btn btn-primary">+ Add room</a>@endif
    </div>

    @if ($view === 'grid')
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
            @forelse ($rooms as $room)
                <div class="card p-4">
                    <div class="flex items-start justify-between">
                        <p class="text-xl font-bold">{{ $room->room_number }}</p>
                        <span class="badge {{ $room->occupancy_status === 'available' ? 'bg-teal-100 text-teal-800' : ($room->occupancy_status === 'occupied' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800') }}">{{ str_replace('_', ' ', $room->occupancy_status) }}</span>
                    </div>
                    <p class="mt-1 text-xs text-gray-500">{{ $room->roomType?->name }} · Floor {{ $room->floor ?: '—' }}</p>
                    <p class="mt-3 text-xs">Housekeeping: <span class="badge {{ $room->housekeeping_status === 'ready' ? 'bg-teal-100 text-teal-800' : 'bg-gray-100 text-gray-700' }}">{{ $room->housekeeping_status }}</span></p>
                    @if ($room->maintenance_status !== 'ok')<p class="mt-1 text-xs text-red-600">⚠ {{ str_replace('_', ' ', $room->maintenance_status) }}</p>@endif
                    @if (auth()->user()->hasPermission('rooms.manage'))
                        <div class="mt-3 flex gap-1">
                            @foreach (['available', 'occupied'] as $s)
                                <form method="POST" action="{{ route('rooms.status', $room) }}">@csrf<input type="hidden" name="field" value="occupancy_status"><input type="hidden" name="value" value="{{ $s }}"><button class="btn btn-secondary btn-sm">{{ ucfirst($s) }}</button></form>
                            @endforeach
                            <form method="POST" action="{{ route('rooms.status', $room) }}">@csrf<input type="hidden" name="field" value="housekeeping_status"><input type="hidden" name="value" value="ready"><button class="btn btn-secondary btn-sm">Mark ready</button></form>
                        </div>
                    @endif
                </div>
            @empty
                <p class="col-span-full card p-8 text-center text-sm text-gray-500">No rooms match. Add rooms via the wizard or “+ Add room”.</p>
            @endforelse
        </div>
    @else
        <div class="card overflow-hidden">
            <div class="overflow-x-auto"><table class="w-full">
                <thead class="bg-gray-50"><tr><th class="table-th">Room</th><th class="table-th">Type</th><th class="table-th">Floor</th><th class="table-th">Occupancy</th><th class="table-th">Housekeeping</th><th class="table-th">Maintenance</th><th class="table-th text-right">Actions</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                @forelse ($rooms as $room)
                    <tr>
                        <td class="table-td font-semibold">{{ $room->room_number }}</td>
                        <td class="table-td">{{ $room->roomType?->name }}</td>
                        <td class="table-td">{{ $room->floor ?: '—' }}</td>
                        <td class="table-td"><span class="badge bg-teal-100 text-teal-800">{{ str_replace('_', ' ', $room->occupancy_status) }}</span></td>
                        <td class="table-td"><span class="badge bg-gray-100 text-gray-700">{{ $room->housekeeping_status }}</span></td>
                        <td class="table-td">{{ str_replace('_', ' ', $room->maintenance_status) }}</td>
                        <td class="table-td whitespace-nowrap text-right">
                            @if (auth()->user()->can('update', $room))<a href="{{ route('rooms.edit', $room) }}" class="btn btn-secondary btn-sm">Edit</a>@endif
                            @if (auth()->user()->can('delete', $room))<form method="POST" action="{{ route('rooms.destroy', $room) }}" class="inline" onsubmit="return confirm('Delete room {{ $room->room_number }}?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Delete</button></form>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="table-td py-8 text-center text-gray-500">No rooms found.</td></tr>
                @endforelse
                </tbody>
            </table></div>
            <div class="border-t border-gray-100 px-4 py-3">{{ $rooms->links() }}</div>
        </div>
    @endif
@endsection
