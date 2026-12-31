@extends('layouts.app', ['title' => 'Booking calendar'])
@section('content')
    @php
        $statusColors = ['pending' => 'bg-amber-500', 'confirmed' => 'bg-teal-600', 'checked_in' => 'bg-blue-600', 'checked_out' => 'bg-gray-400', 'on_hold' => 'bg-purple-500', 'no_show' => 'bg-red-500'];
    @endphp
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('calendar.index', ['date' => $start->copy()->subWeek()->toDateString()]) }}" class="btn btn-secondary btn-sm">← Previous week</a>
        <form method="GET" class="flex items-center gap-2"><input type="date" name="date" value="{{ $start->toDateString() }}" class="w-44"><button class="btn btn-secondary btn-sm">Go</button></form>
        <a href="{{ route('calendar.index', ['date' => now()->toDateString()]) }}" class="btn btn-secondary btn-sm">This week</a>
        <a href="{{ route('calendar.index', ['date' => $start->copy()->addWeek()->toDateString()]) }}" class="btn btn-secondary btn-sm">Next week →</a>
        <span class="ml-2 text-sm font-semibold">{{ $start->format('d M Y') }} – {{ $start->copy()->addDays(6)->format('d M Y') }}</span>
        @if (auth()->user()->hasPermission('reservations.create'))<a href="{{ route('reservations.create') }}" class="btn btn-primary btn-sm ml-auto">+ New reservation</a>@endif
    </div>
    <p class="mb-3 text-xs text-gray-500">Click an empty cell to book · click a block for details · drag a block to another date to move it (server-validated, inventory-safe) · colours: pending amber, confirmed teal, checked-in blue.</p>

    <div class="card overflow-x-auto">
        <table class="w-full min-w-[900px] border-collapse text-sm">
            <thead>
                <tr class="bg-gray-50">
                    <th class="sticky left-0 border border-gray-100 bg-gray-50 px-3 py-2 text-left">Room type</th>
                    @foreach ($days as $day)
                        <th class="border border-gray-100 px-2 py-2 text-center {{ $day->isToday() ? 'bg-teal-50 text-teal-800' : '' }}">{{ $day->format('D') }}<span class="block text-base font-bold">{{ $day->format('d') }}</span><span class="block text-[11px] font-normal text-gray-400">{{ $day->format('M') }}</span></th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
            @forelse ($types as $type)
                <tr>
                    <td class="sticky left-0 border border-gray-100 bg-white px-3 py-2 font-semibold">{{ $type->name }}<span class="block text-xs font-normal text-gray-400">{{ $roomsByType->get($type->id)?->count() ?? 0 }} room(s) · ₹{{ number_format((float) $type->base_rate, 0) }}</span></td>
                    @foreach ($days as $day)
                        @php $date = $day->toDateString(); @endphp
                        <td class="calendar-cell h-20 border border-gray-100 align-top"
                            data-date="{{ $date }}"
                            ondragover="event.preventDefault(); this.classList.add('bg-teal-50')"
                            ondragleave="this.classList.remove('bg-teal-50')"
                            ondrop="dropReservation(event, '{{ $date }}', this)">
                            @foreach ($reservations->where('room_type_id', $type->id)->filter(fn ($r) => $r->arrival_date->toDateString() <= $date && $r->departure_date->toDateString() > $date) as $r)
                                <div draggable="{{ auth()->user()->can('update', $r) && $r->isActive() ? 'true' : 'false' }}"
                                     data-reservation="{{ $r->id }}"
                                     ondragstart="event.dataTransfer.setData('text/plain', '{{ $r->id }}')"
                                     class="mb-1 cursor-move rounded px-1.5 py-1 text-[11px] font-semibold text-white {{ $statusColors[$r->booking_status] ?? 'bg-gray-500' }} hover:opacity-85">
                                    <a href="{{ route('reservations.show', $r) }}" class="text-white">{{ $r->reservation_number }}</a>
                                    <span class="block font-normal">{{ $r->guest?->full_name }} · {{ $r->reservationRooms->pluck('room.room_number')->filter()->implode(',') ?: '—' }}</span>
                                </div>
                            @endforeach
                            <a href="{{ route('reservations.create', ['arrival_date' => $date, 'departure_date' => \Carbon\Carbon::parse($date)->addDay()->toDateString(), 'room_type_id' => $type->id]) }}" class="block px-1 text-[11px] text-teal-600 hover:underline">+ book</a>
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">No room types configured yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <p id="calendar-feedback" class="mt-3 text-sm font-medium text-teal-700"></p>

    <script>
        async function dropReservation(event, date, cell) {
            event.preventDefault();
            cell.classList.remove('bg-teal-50');
            const id = event.dataTransfer.getData('text/plain');
            if (!id) return;
            const feedback = document.getElementById('calendar-feedback');
            feedback.textContent = 'Moving reservation…';
            try {
                const res = await fetch('/reservations/' + id + '/move', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content},
                    body: JSON.stringify({arrival_date: date})
                });
                const data = await res.json();
                if (!res.ok) {
                    feedback.className = 'mt-3 text-sm font-medium text-red-600';
                    feedback.textContent = (data.errors ? Object.values(data.errors).flat().join(' ') : 'Move rejected by validation.');
                    return;
                }
                feedback.className = 'mt-3 text-sm font-medium text-teal-700';
                feedback.textContent = 'Reservation moved to ' + date + '. Reloading…';
                setTimeout(() => location.reload(), 500);
            } catch (e) {
                feedback.textContent = 'Move failed — please refresh and try again.';
            }
        }
    </script>
@endsection
