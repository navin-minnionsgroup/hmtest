@php
    $reservation = $reservation ?? new \App\Modules\Reservations\Models\Reservation;
    $creating = ! $reservation->exists;
    $guest = $reservation->guest;
@endphp
<div x-data="{
    arrival: '{{ old('arrival_date', $reservation->arrival_date?->toDateString() ?? request('arrival_date', now()->addDay()->toDateString())) }}',
    departure: '{{ old('departure_date', $reservation->departure_date?->toDateString() ?? request('departure_date', now()->addDays(2)->toDateString())) }}',
    typeId: '{{ old('room_type_id', $reservation->room_type_id ?? request('room_type_id', '')) }}',
    rooms: {{ (int) old('rooms_count', $reservation->rooms_count ?? 1) }},
    available: null,
    async check() {
        if (!this.typeId || !this.arrival || !this.departure || this.departure <= this.arrival) { this.available = null; return; }
        try {
            const r = await fetch('/reservations/availability?room_type_id=' + this.typeId + '&arrival_date=' + this.arrival + '&departure_date=' + this.departure, {headers: {'Accept': 'application/json'}});
            const j = await r.json();
            this.available = j.available;
        } catch(e) { this.available = null; }
    }
}" x-init="check()">

    @if ($creating)
        <h3 class="mb-3 font-bold">Guest</h3>
        <div class="mb-6 grid gap-4 sm:grid-cols-2">
            <div><label>First name *</label><input name="first_name" value="{{ old('first_name') }}" required></div>
            <div><label>Last name</label><input name="last_name" value="{{ old('last_name') }}"></div>
            <div><label>Mobile</label><input name="mobile" value="{{ old('mobile') }}" placeholder="Repeat guests are matched by mobile"></div>
            <div><label>Email</label><input type="email" name="email" value="{{ old('email') }}"></div>
            <div><label>City</label><input name="city" value="{{ old('city') }}"></div>
        </div>
    @else
        <p class="mb-6 rounded-lg bg-gray-50 px-4 py-3 text-sm">Guest: <strong>{{ $guest?->full_name }}</strong> · {{ $guest?->mobile }} · {{ $guest?->email }} <span class="text-gray-400">(guest editing lives in the Guests/CRM phase)</span></p>
    @endif

    <h3 class="mb-3 font-bold">Stay</h3>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div><label>Room type *</label><select name="room_type_id" required x-model="typeId" @change="check()">
            <option value="">Select…</option>
            @foreach ($types as $type)<option value="{{ $type->id }}" @selected((string) old('room_type_id', $reservation->room_type_id ?? request('room_type_id')) === (string) $type->id)>{{ $type->name }} — ₹{{ number_format((float) $type->base_rate, 0) }}/night</option>@endforeach
        </select></div>
        <div><label>Specific room (optional)</label><select name="room_id"><option value="">Assign later</option>
            @foreach ($rooms as $room)<option value="{{ $room->id }}" @selected(old('room_id') == $room->id)>{{ $room->room_number }} · {{ $room->roomType?->name ?? '' }} · {{ $room->housekeeping_status }}</option>@endforeach
        </select></div>
        <div><label>Arrival *</label><input type="date" name="arrival_date" required x-model="arrival" @change="check()"></div>
        <div><label>Departure *</label><input type="date" name="departure_date" required x-model="departure" @change="check()"></div>
        <div><label>Adults *</label><input type="number" name="adults" min="1" value="{{ old('adults', $reservation->adults ?? 1) }}" required></div>
        <div><label>Children</label><input type="number" name="children" min="0" value="{{ old('children', $reservation->children ?? 0) }}"></div>
        <div><label>Rooms *</label><input type="number" name="rooms_count" min="1" max="20" required x-model.number="rooms"></div>
        <div><label>Status</label><select name="booking_status">
            @foreach (['pending', 'confirmed', 'on_hold'] as $s)<option value="{{ $s }}" @selected(old('booking_status', $reservation->booking_status ?? 'pending') === $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>@endforeach
        </select></div>
    </div>
    <p class="mt-2 text-sm" x-show="available !== null">
        <span x-show="available >= rooms" class="font-semibold text-teal-700" x-text="available + ' room(s) available for these dates ✓'"></span>
        <span x-show="available < rooms" class="font-semibold text-red-600" x-text="'Only ' + available + ' room(s) available — booking cannot be saved for ' + rooms + ' room(s).'"></span>
    </p>

    <h3 class="mb-3 mt-6 font-bold">Source &amp; charges</h3>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div><label>Booking source *</label><select name="source" required>
            @foreach (\App\Modules\Reservations\Models\Reservation::SOURCES as $code => $name)<option value="{{ $code }}" @selected(old('source', $reservation->source ?? 'walk_in') === $code)>{{ $name }}</option>@endforeach
        </select></div>
        <div><label>External booking ID</label><input name="external_booking_id" value="{{ old('external_booking_id', $reservation->external_booking_id) }}" placeholder="OTA confirmation no."></div>
        <div><label>Discount (₹)</label><input type="number" step="0.01" min="0" name="discount_amount" value="{{ old('discount_amount', $reservation->discount_amount ?? 0) }}"></div>
        @if ($creating)
            <div><label>Advance payment (₹)</label><input type="number" step="0.01" min="0" name="advance_payment" value="{{ old('advance_payment', 0) }}"></div>
            <div><label>Advance method</label><select name="payment_method">
                @foreach (\App\Modules\Billing\Models\Payment::METHODS as $m)<option value="{{ $m }}" @selected(old('payment_method', 'cash') === $m)>{{ str_replace('_', ' ', $m) }}</option>@endforeach
            </select></div>
            <div><label>Payment reference</label><input name="payment_reference" value="{{ old('payment_reference') }}"></div>
        @endif
    </div>
    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <div><label>Special requests</label><textarea name="special_requests" rows="2">{{ old('special_requests', $reservation->special_requests) }}</textarea></div>
        <div><label>Internal notes</label><textarea name="internal_notes" rows="2">{{ old('internal_notes', $reservation->internal_notes) }}</textarea></div>
    </div>
</div>
