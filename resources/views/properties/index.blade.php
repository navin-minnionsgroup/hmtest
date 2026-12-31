@extends('layouts.app', ['title' => 'Properties'])
@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <form method="GET" class="flex flex-1 gap-2"><input name="search" value="{{ request('search') }}" placeholder="Search by name, code or city…" class="max-w-md"><button class="btn btn-secondary">Search</button></form>
        @if (auth()->user()->hasPermission('settings.manage'))
            <a href="{{ route('wizard.create') }}" class="btn btn-secondary">Setup wizard</a>
            <a href="{{ route('properties.create') }}" class="btn btn-primary">+ New property</a>
        @endif
    </div>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="w-full">
            <thead class="bg-gray-50"><tr><th class="table-th">Hotel</th><th class="table-th">Location</th><th class="table-th">GSTIN</th><th class="table-th">Check-in/out</th><th class="table-th">Status</th><th class="table-th text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($properties as $property)
                <tr>
                    <td class="table-td"><span class="font-semibold">{{ $property->name }}</span><span class="block text-xs text-gray-400">{{ $property->code }} · {{ $property->legal_name }}</span></td>
                    <td class="table-td">{{ $property->city }}, {{ $property->state }} {{ $property->pin_code }}</td>
                    <td class="table-td">{{ $property->gstin ?: '—' }}</td>
                    <td class="table-td">{{ substr($property->check_in_time, 0, 5) }} / {{ substr($property->check_out_time, 0, 5) }}</td>
                    <td class="table-td"><span class="badge {{ $property->status === 'active' ? 'bg-teal-100 text-teal-800' : 'bg-gray-100 text-gray-600' }}">{{ $property->status }}</span></td>
                    <td class="table-td whitespace-nowrap text-right">
                        <form method="POST" action="{{ route('properties.switch', $property) }}" class="inline">@csrf<button class="btn btn-secondary btn-sm">Switch to</button></form>
                        @if (auth()->user()->can('update', $property))<a href="{{ route('properties.edit', $property) }}" class="btn btn-secondary btn-sm">Edit</a>@endif
                        @if (auth()->user()->can('delete', $property))
                            <form method="POST" action="{{ route('properties.destroy', $property) }}" class="inline" onsubmit="return confirm('Delete this property?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Delete</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="table-td py-8 text-center text-gray-500">No properties found. <a class="font-semibold text-teal-700" href="{{ route('wizard.create') }}">Set one up</a>.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-gray-100 px-4 py-3">{{ $properties->links() }}</div>
    </div>
@endsection
