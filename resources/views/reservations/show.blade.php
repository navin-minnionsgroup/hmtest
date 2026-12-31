@extends('layouts.app', ['title' => $reservation->reservation_number])
@section('content')
    @php
        $statusColors = ['pending' => 'bg-amber-100 text-amber-800', 'confirmed' => 'bg-teal-100 text-teal-800', 'checked_in' => 'bg-blue-100 text-blue-800', 'checked_out' => 'bg-gray-100 text-gray-600', 'cancelled' => 'bg-red-100 text-red-700', 'no_show' => 'bg-red-100 text-red-700', 'on_hold' => 'bg-purple-100 text-purple-800'];
        $canEdit = auth()->user()->can('update', $reservation);
    @endphp
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <div class="flex-1">
            <h2 class="text-xl font-bold">{{ $reservation->reservation_number }} <span class="badge ml-2 {{ $statusColors[$reservation->booking_status] ?? 'bg-gray-100' }}">{{ str_replace('_', ' ', $reservation->booking_status) }}</span></h2>
            <p class="text-sm text-gray-500">{{ \App\Modules\Reservations\Models\Reservation::SOURCES[$reservation->source] ?? $reservation->source }} @if ($reservation->external_booking_id) · Ext: {{ $reservation->external_booking_id }} @endif</p>
        </div>
        @if ($canEdit && $reservation->isActive())<a href="{{ route('reservations.edit', $reservation) }}" class="btn btn-secondary">Modify</a>@endif
        <a href="{{ route('reservations.index') }}" class="btn btn-secondary">← All reservations</a>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card p-5">
            <h3 class="mb-3 font-bold">Guest &amp; stay</h3>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-gray-400">Guest</dt><dd class="font-medium">{{ $reservation->guest?->full_name }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">Mobile / email</dt><dd>{{ $reservation->guest?->mobile }} · {{ $reservation->guest?->email }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">Arrival → departure</dt><dd>{{ $reservation->arrival_date->format('d M Y') }} → {{ $reservation->departure_date->format('d M Y') }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">Nights / guests</dt><dd>{{ $reservation->nights }} · {{ $reservation->adults }}A + {{ $reservation->children }}C</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">Room type</dt><dd>{{ $reservation->roomType?->name }} × {{ $reservation->rooms_count }}</dd></div>
                @if ($reservation->special_requests)<div><dt class="text-gray-400">Special requests</dt><dd>{{ $reservation->special_requests }}</dd></div>@endif
                @if ($reservation->internal_notes)<div><dt class="text-gray-400">Internal notes</dt><dd>{{ $reservation->internal_notes }}</dd></div>@endif
            </dl>
        </div>

        <div class="card p-5">
            <h3 class="mb-3 font-bold">Charges (folio)</h3>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-gray-400">Rate / night</dt><dd>₹{{ number_format((float) $reservation->room_rate, 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">Discount</dt><dd>− ₹{{ number_format((float) $reservation->discount_amount, 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">Taxes</dt><dd>₹{{ number_format((float) $reservation->tax_amount, 2) }}</dd></div>
                <div class="flex justify-between border-t border-gray-100 pt-2"><dt class="font-semibold">Total</dt><dd class="font-bold">₹{{ number_format((float) $reservation->total_amount, 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">Paid</dt><dd>₹{{ number_format((float) $reservation->advance_payment, 2) }} ({{ $reservation->payment_status }})</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">Balance</dt><dd class="font-semibold">₹{{ number_format((float) $reservation->balance_amount, 2) }}</dd></div>
            </dl>
            @if ($reservation->folio)
                <p class="mt-3"><a class="text-sm font-semibold text-teal-700" href="{{ route('billing.folio', $reservation->folio) }}">Open folio &amp; billing →</a></p>
                <p class="mt-3 text-xs leading-relaxed text-gray-500">
                    @foreach ($reservation->folio->items as $item){{ $item->description }}: ₹{{ number_format((float) $item->amount, 2) }}<br>@endforeach
                    @foreach ($reservation->folio->payments as $p){{ $p->payment_number }} · {{ $p->payment_method }} · ₹{{ number_format((float) $p->amount, 2) }}<br>@endforeach
                </p>
            @endif
        </div>

        <div class="card p-5">
            <h3 class="mb-3 font-bold">Room assignment</h3>
            @foreach ($reservation->reservationRooms as $rr)
                <div class="mb-3 rounded-lg border border-gray-100 p-3 text-sm">
                    <p class="font-medium">Room {{ $rr->room?->room_number ?? '— unassigned —' }} <span class="text-gray-400">({{ $rr->adults }}A/{{ $rr->children }}C)</span></p>
                    @if ($canEdit && $reservation->isActive() && $reservation->booking_status !== 'checked_in')
                        <form method="POST" action="{{ route('reservations.assign-room', $reservation) }}" class="mt-2 flex gap-1.5">
                            @csrf
                            <input type="hidden" name="reservation_room_id" value="{{ $rr->id }}">
                            <select name="room_id" class="flex-1">
                                @foreach ($freeRooms as $room)<option value="{{ $room->id }}">{{ $room->room_number }} · {{ $room->housekeeping_status }}</option>@endforeach
                            </select>
                            <button class="btn btn-primary btn-sm">Assign</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <div class="card mt-4 flex flex-wrap items-center gap-2 p-4">
        <span class="mr-2 text-sm font-bold">Actions</span>
        @if (auth()->user()->can('update', $reservation) && in_array($reservation->booking_status, ['pending', 'on_hold']))
            <form method="POST" action="{{ route('reservations.confirm', $reservation) }}">@csrf<button class="btn btn-primary btn-sm">Confirm booking</button></form>
        @endif
        @if (auth()->user()->can('checkin', $reservation) && in_array($reservation->booking_status, ['pending', 'confirmed']))
            <form method="POST" action="{{ route('reservations.checkin', $reservation) }}" class="flex items-center gap-2">
                @csrf
                <select name="room_id" class="w-44"><option value="">Auto-assign room</option>
                    @foreach ($freeRooms as $room)<option value="{{ $room->id }}">Room {{ $room->room_number }}</option>@endforeach</select>
                <button class="btn btn-primary btn-sm">Check in guest</button>
            </form>
        @endif
        @if (auth()->user()->can('checkout', $reservation) && $reservation->booking_status === 'checked_in')
            <form method="POST" action="{{ route('reservations.checkout', $reservation) }}" class="flex flex-wrap items-center gap-2">
                @csrf
                <input type="number" step="0.01" name="payment_amount" value="{{ $reservation->balance_amount > 0 ? $reservation->balance_amount : '' }}" placeholder="Settle balance ₹" class="w-44">
                <select name="payment_method" class="w-40">@foreach (\App\Modules\Billing\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ str_replace('_', ' ', $m) }}</option>@endforeach</select>
                <input name="payment_reference" placeholder="Reference" class="w-36">
                <button class="btn btn-primary btn-sm">Settle &amp; check out</button>
            </form>
        @endif
        @if (auth()->user()->can('update', $reservation) && in_array($reservation->booking_status, ['pending', 'confirmed']))
            <form method="POST" action="{{ route('reservations.noshow', $reservation) }}" onsubmit="return confirm('Mark as no-show?')">@csrf<button class="btn btn-secondary btn-sm">Mark no-show</button></form>
        @endif
        @if (auth()->user()->can('cancel', $reservation) && $reservation->isActive() && $reservation->booking_status !== 'checked_in')
            <form method="POST" action="{{ route('reservations.cancel', $reservation) }}" class="flex items-center gap-2" onsubmit="return confirm('Cancel this reservation and release inventory?')">
                @csrf<input name="reason" placeholder="Cancellation reason" class="w-48"><button class="btn btn-danger btn-sm">Cancel reservation</button>
            </form>
        @endif
        @if (! $canEdit && ! auth()->user()->can('checkin', $reservation) && ! auth()->user()->can('checkout', $reservation))
            <span class="text-sm text-gray-400">Your role has no action permissions for this reservation.</span>
        @endif
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <div class="card p-5">
            <h3 class="mb-3 font-bold">Activity history</h3>
            <ul class="space-y-3 text-sm">
                @forelse ($reservation->statusHistories as $h)
                    <li class="border-l-2 border-teal-600 pl-3">
                        <p class="font-medium">{{ $h->old_status ? str_replace('_', ' ', $h->old_status).' → ' : '' }}{{ str_replace('_', ' ', $h->new_status) }}</p>
                        <p class="text-xs text-gray-500">{{ $h->created_at->format('d M Y, h:i A') }} @if ($h->note) · {{ $h->note }} @endif</p>
                    </li>
                @empty
                    <li class="text-gray-500">No history yet.</li>
                @endforelse
            </ul>
        </div>
        <div class="card p-5">
            <h3 class="mb-3 font-bold">Notes</h3>
            <form method="POST" action="{{ route('reservations.notes', $reservation) }}" class="mb-3 flex gap-2">
                @csrf<input name="note" required placeholder="Add an internal note…" class="flex-1"><button class="btn btn-primary btn-sm">Add note</button>
            </form>
            <ul class="space-y-2 text-sm">
                @forelse ($reservation->notes as $note)
                    <li class="rounded-lg bg-gray-50 px-3 py-2">{{ $note->note }}<span class="block text-xs text-gray-400">{{ $note->created_at->format('d M Y, h:i A') }}</span></li>
                @empty
                    <li class="text-gray-500">No notes.</li>
                @endforelse
            </ul>
        </div>
    </div>
@endsection
