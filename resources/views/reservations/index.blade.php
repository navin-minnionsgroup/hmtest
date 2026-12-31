@extends('layouts.app', ['title' => 'Reservations'])
@section('content')
    @php
        $statusColors = ['pending' => 'bg-amber-100 text-amber-800', 'confirmed' => 'bg-teal-100 text-teal-800', 'checked_in' => 'bg-blue-100 text-blue-800', 'checked_out' => 'bg-gray-100 text-gray-600', 'cancelled' => 'bg-red-100 text-red-700', 'no_show' => 'bg-red-100 text-red-700', 'on_hold' => 'bg-purple-100 text-purple-800'];
    @endphp
    <div class="mb-5 flex flex-wrap items-center gap-2">
        <form method="GET" class="flex flex-wrap flex-1 gap-2">
            <input name="search" value="{{ request('search') }}" placeholder="Reservation no, guest or mobile…" class="max-w-[220px]">
            <select name="status" class="max-w-[170px]"><option value="">All statuses</option>
                @foreach (\App\Modules\Reservations\Models\Reservation::STATUSES as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>@endforeach</select>
            <select name="source" class="max-w-[190px]"><option value="">All sources</option>
                @foreach (\App\Modules\Reservations\Models\Reservation::SOURCES as $code => $name)<option value="{{ $code }}" @selected(request('source') === $code)>{{ $name }}</option>@endforeach</select>
            <input type="date" name="from" value="{{ request('from') }}" class="max-w-[160px]">
            <input type="date" name="to" value="{{ request('to') }}" class="max-w-[160px]">
            <button class="btn btn-secondary">Filter</button>
        </form>
        @if (auth()->user()->hasPermission('reservations.create'))<a href="{{ route('reservations.create') }}" class="btn btn-primary">+ New reservation</a>@endif
    </div>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="w-full">
            <thead class="bg-gray-50"><tr><th class="table-th">Reservation</th><th class="table-th">Guest</th><th class="table-th">Stay</th><th class="table-th">Room</th><th class="table-th">Source</th><th class="table-th">Status</th><th class="table-th">Balance</th><th class="table-th text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($reservations as $r)
                <tr>
                    <td class="table-td"><a class="font-semibold text-teal-700" href="{{ route('reservations.show', $r) }}">{{ $r->reservation_number }}</a><span class="block text-xs text-gray-400">{{ $r->external_booking_id }}</span></td>
                    <td class="table-td">{{ $r->guest?->full_name }}<span class="block text-xs text-gray-400">{{ $r->guest?->mobile }}</span></td>
                    <td class="table-td">{{ $r->arrival_date->format('d M') }} → {{ $r->departure_date->format('d M Y') }}<span class="block text-xs text-gray-400">{{ $r->nights }} night(s) · {{ $r->adults }}A/{{ $r->children }}C</span></td>
                    <td class="table-td">{{ $r->roomType?->name }}<span class="block text-xs text-gray-400">Room {{ $r->reservationRooms->pluck('room.room_number')->filter()->implode(', ') ?: 'unassigned' }} × {{ $r->rooms_count }}</span></td>
                    <td class="table-td">{{ \App\Modules\Reservations\Models\Reservation::SOURCES[$r->source] ?? $r->source }}</td>
                    <td class="table-td"><span class="badge {{ $statusColors[$r->booking_status] ?? 'bg-gray-100' }}">{{ str_replace('_', ' ', $r->booking_status) }}</span></td>
                    <td class="table-td">₹{{ number_format((float) $r->balance_amount, 2) }}</td>
                    <td class="table-td whitespace-nowrap text-right"><a href="{{ route('reservations.show', $r) }}" class="btn btn-secondary btn-sm">View</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="table-td py-8 text-center text-gray-500">No reservations match. <a class="font-semibold text-teal-700" href="{{ route('reservations.create') }}">Create one</a>.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-gray-100 px-4 py-3">{{ $reservations->links() }}</div>
    </div>
@endsection
