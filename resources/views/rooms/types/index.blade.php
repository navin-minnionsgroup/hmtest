@extends('layouts.app', ['title' => 'Room types'])
@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-2">
        <form method="GET" class="flex flex-1 gap-2"><input name="search" value="{{ request('search') }}" placeholder="Search room types…" class="max-w-md"><button class="btn btn-secondary">Search</button></form>
        @if (auth()->user()->hasPermission('rooms.manage'))<a href="{{ route('room-types.create') }}" class="btn btn-primary">+ New room type</a>@endif
    </div>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="w-full">
            <thead class="bg-gray-50"><tr><th class="table-th">Category</th><th class="table-th">Occupancy</th><th class="table-th">Base rate</th><th class="table-th">Rooms</th><th class="table-th">Status</th><th class="table-th text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($roomTypes as $type)
                <tr>
                    <td class="table-td"><span class="font-semibold">{{ $type->name }}</span><span class="block text-xs text-gray-400">{{ $type->code }} · {{ $type->bed_configuration }}</span></td>
                    <td class="table-td">Max {{ $type->max_occupancy }} ({{ $type->adult_capacity }}A + {{ $type->child_capacity }}C, base {{ $type->base_occupancy }})</td>
                    <td class="table-td">₹{{ number_format((float) $type->base_rate, 2) }}</td>
                    <td class="table-td">{{ $type->rooms_count }}</td>
                    <td class="table-td"><span class="badge {{ $type->is_active ? 'bg-teal-100 text-teal-800' : 'bg-gray-100 text-gray-600' }}">{{ $type->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td class="table-td whitespace-nowrap text-right">
                        @if (auth()->user()->hasPermission('rooms.manage'))
                            <a href="{{ route('room-types.edit', $type) }}" class="btn btn-secondary btn-sm">Edit</a>
                            <form method="POST" action="{{ route('room-types.destroy', $type) }}" class="inline" onsubmit="return confirm('Delete {{ $type->name }}?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Delete</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="table-td py-8 text-center text-gray-500">No room types yet.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-gray-100 px-4 py-3">{{ $roomTypes->links() }}</div>
    </div>
@endsection
