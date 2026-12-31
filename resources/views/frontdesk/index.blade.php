@extends('layouts.app', ['title' => 'Front desk'])
@section('content')
    <div class="mb-5 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Arrivals today</p><p class="mt-2 text-3xl font-bold">{{ $arrivals->count() }}</p></div>
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Departures today</p><p class="mt-2 text-3xl font-bold">{{ $departures->count() }}</p></div>
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Rooms ready</p><p class="mt-2 text-3xl font-bold">{{ $roomsReady }}</p><p class="text-xs text-gray-400">{{ $roomsAwaiting }} awaiting housekeeping</p></div>
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">In-house guests</p><p class="mt-2 text-3xl font-bold">{{ $inHouse->count() }}</p></div>
    </div>

    <div class="grid gap-4 xl:grid-cols-2">
        <div class="card overflow-hidden">
            <div class="border-b border-gray-100 px-5 py-3 font-bold">Today's arrivals ({{ $today }})</div>
            <ul class="divide-y divide-gray-100">
                @forelse ($arrivals as $r)
                    <li class="flex flex-wrap items-center gap-2 px-5 py-3 text-sm">
                        <a href="{{ route('reservations.show', $r) }}" class="font-semibold text-teal-700">{{ $r->reservation_number }}</a>
                        <span>{{ $r->guest?->full_name }}</span>
                        <span class="text-gray-400">{{ $r->roomType?->name }} · {{ $r->reservationRooms->pluck('room.room_number')->filter()->implode(',') ?: 'unassigned' }}</span>
                        <span class="ml-auto flex items-center gap-2">
                            <span class="badge {{ $r->balance_amount > 0 ? 'bg-amber-100 text-amber-800' : 'bg-teal-100 text-teal-800' }}">₹{{ number_format((float) $r->balance_amount, 0) }} due</span>
                            @if (auth()->user()->can('checkin', $r))
                                <form method="POST" action="{{ route('reservations.checkin', $r) }}">@csrf<button class="btn btn-primary btn-sm">Check in</button></form>
                            @endif
                        </span>
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-gray-500">No arrivals expected today. <a class="font-semibold text-teal-700" href="{{ route('reservations.create') }}">Create a walk-in booking</a>.</li>
                @endforelse
            </ul>
        </div>

        <div class="card overflow-hidden">
            <div class="border-b border-gray-100 px-5 py-3 font-bold">Today's departures</div>
            <ul class="divide-y divide-gray-100">
                @forelse ($departures as $r)
                    <li class="flex flex-wrap items-center gap-2 px-5 py-3 text-sm">
                        <a href="{{ route('reservations.show', $r) }}" class="font-semibold text-teal-700">{{ $r->reservation_number }}</a>
                        <span>{{ $r->guest?->full_name }}</span>
                        <span class="text-gray-400">Room {{ $r->reservationRooms->pluck('room.room_number')->filter()->implode(',') }}</span>
                        <span class="ml-auto flex items-center gap-2">
                            <span class="badge {{ $r->balance_amount > 0 ? 'bg-amber-100 text-amber-800' : 'bg-teal-100 text-teal-800' }}">₹{{ number_format((float) $r->balance_amount, 0) }} due</span>
                            @if (auth()->user()->can('checkout', $r))
                                <a href="{{ route('reservations.show', $r) }}" class="btn btn-primary btn-sm">Settle &amp; check out</a>
                            @endif
                        </span>
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-gray-500">No in-house guests departing today.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="mt-4 grid gap-4 xl:grid-cols-2">
        <div class="card overflow-hidden">
            <div class="border-b border-gray-100 px-5 py-3 font-bold">Currently in-house</div>
            <ul class="divide-y divide-gray-100">
                @forelse ($inHouse as $r)
                    <li class="px-5 py-3 text-sm"><a href="{{ route('reservations.show', $r) }}" class="font-semibold text-teal-700">{{ $r->reservation_number }}</a> · {{ $r->guest?->full_name }} · Room {{ $r->reservationRooms->pluck('room.room_number')->filter()->implode(',') }} <span class="text-gray-400">until {{ $r->departure_date->format('d M') }}</span></li>
                @empty
                    <li class="px-5 py-6 text-sm text-gray-500">The hotel is empty right now.</li>
                @endforelse
            </ul>
        </div>
        <div class="card overflow-hidden">
            <div class="border-b border-gray-100 px-5 py-3 font-bold">Pending payments</div>
            <ul class="divide-y divide-gray-100">
                @forelse ($pendingPayments as $r)
                    <li class="flex items-center gap-2 px-5 py-3 text-sm"><a href="{{ route('reservations.show', $r) }}" class="font-semibold text-teal-700">{{ $r->reservation_number }}</a><span>{{ $r->guest?->full_name }}</span><span class="ml-auto font-semibold">₹{{ number_format((float) $r->balance_amount, 2) }}</span></li>
                @empty
                    <li class="px-5 py-6 text-sm text-gray-500">No outstanding balances. ✓</li>
                @endforelse
            </ul>
        </div>
    </div>
@endsection
