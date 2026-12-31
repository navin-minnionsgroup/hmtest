@extends('layouts.app', ['title' => 'Dashboard'])
@section('content')
    @if (! auth()->user()->is_saas_admin && auth()->user()->accessibleProperties()->count() === 0)
        <div class="card mb-6 border-teal-200 bg-teal-50 p-6">
            <h2 class="text-lg font-bold text-teal-900">Set up your first property</h2>
            <p class="mt-1 text-sm text-teal-800">Add hotel details, room categories, physical rooms, rate plans, taxes and users in one guided wizard.</p>
            <a href="{{ route('wizard.create') }}" class="btn btn-primary mt-4">Start property setup wizard</a>
        </div>
    @endif

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([
            ['Properties', $stats['properties'], 'Properties you can access'],
            ['Physical rooms', $stats['rooms'], 'Active inventory count'],
            ['Room types', $stats['room_types'], 'Categories configured'],
            ['Available rooms', $stats['available'], 'Occupancy status = available'],
            ['Occupied rooms', $stats['occupied'], 'Currently occupied'],
            ['Ready to sell', $stats['ready'], 'Housekeeping status = ready'],
            ['Needs attention', $stats['dirty'], 'Dirty or being cleaned'],
            ['Out of order', $stats['out_of_order'], 'Needs maintenance'],
        ] as [$label, $value, $hint])
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $label }}</p>
                <p class="mt-2 text-3xl font-bold">{{ $value }}</p>
                <p class="mt-1 text-xs text-gray-400">{{ $hint }}</p>
            </div>
        @endforeach
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
            <h2 class="font-bold">Recently updated rooms</h2>
            <a href="{{ route('rooms.index') }}" class="text-sm font-semibold text-teal-700">View all rooms →</a>
        </div>
        @if ($recentRooms->isEmpty())
            <p class="px-5 py-8 text-sm text-gray-500">No rooms yet for the current property. <a class="font-semibold text-teal-700" href="{{ route('wizard.create') }}">Run the setup wizard</a> or <a class="font-semibold text-teal-700" href="{{ route('rooms.create') }}">add a room manually</a>.</p>
        @else
            <div class="overflow-x-auto"><table class="w-full">
                <thead class="bg-gray-50"><tr><th class="table-th">Room</th><th class="table-th">Type</th><th class="table-th">Occupancy</th><th class="table-th">Housekeeping</th><th class="table-th">Maintenance</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                @foreach ($recentRooms as $room)
                    <tr>
                        <td class="table-td font-semibold">{{ $room->room_number }}<span class="block text-xs font-normal text-gray-400">Floor {{ $room->floor ?: '—' }}</span></td>
                        <td class="table-td">{{ $room->roomType?->name }}</td>
                        <td class="table-td"><span class="badge bg-teal-100 text-teal-800">{{ str_replace('_', ' ', $room->occupancy_status) }}</span></td>
                        <td class="table-td"><span class="badge bg-amber-100 text-amber-800">{{ $room->housekeeping_status }}</span></td>
                        <td class="table-td">{{ $room->maintenance_status }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </div>

    @livewire('rooms-needing-attention')

    <div class="mt-6 grid gap-4 md:grid-cols-3">
        <a href="{{ route('rooms.index', ['view' => 'grid']) }}" class="card p-5 hover:border-teal-300"><p class="font-bold">Room board</p><p class="mt-1 text-sm text-gray-500">Grid view with occupancy and housekeeping readiness as separate indicators.</p></a>
        <a href="{{ route('properties.index') }}" class="card p-5 hover:border-teal-300"><p class="font-bold">Properties</p><p class="mt-1 text-sm text-gray-500">Manage every hotel under your company. Data is always tenant-scoped.</p></a>
        <a href="{{ route('staff.index') }}" class="card p-5 hover:border-teal-300"><p class="font-bold">Staff &amp; roles</p><p class="mt-1 text-sm text-gray-500">Assign system or custom roles (owners can create their own).</p></a>
    </div>
@endsection
