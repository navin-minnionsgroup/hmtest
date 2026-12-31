<div class="card mt-6 p-5">
    <div class="mb-3 flex items-center justify-between">
        <h2 class="font-bold">Rooms needing housekeeping attention</h2>
        <button wire:click="$refresh" class="btn btn-secondary btn-sm">Refresh</button>
    </div>
    @if ($rooms->isEmpty())
        <p class="text-sm text-gray-500">All rooms are clean, inspected or ready.</p>
    @else
        <ul class="divide-y divide-gray-100">
            @foreach ($rooms as $room)
                <li class="flex flex-wrap items-center gap-2 py-2.5 text-sm">
                    <span class="font-semibold">Room {{ $room->room_number }}</span>
                    <span class="text-gray-500">{{ $room->roomType?->name }}</span>
                    <span class="badge bg-amber-100 text-amber-800">{{ $room->housekeeping_status }}</span>
                    <span class="badge bg-gray-100 text-gray-600">{{ str_replace('_', ' ', $room->occupancy_status) }}</span>
                    @if (auth()->user()->hasPermission('rooms.manage') || auth()->user()->hasPermission('housekeeping.update'))
                        <button wire:click="markReady({{ $room->id }})" wire:loading.attr="disabled" class="btn btn-primary btn-sm ml-auto">Mark ready</button>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</div>
