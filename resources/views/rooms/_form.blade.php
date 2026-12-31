@php $room = $room ?? new \App\Modules\Rooms\Models\Room; @endphp
<div class="grid gap-4 sm:grid-cols-2">
    <div><label>Room type *</label><select name="room_type_id" required>
        <option value="">Select type…</option>
        @foreach ($types as $type)<option value="{{ $type->id }}" @selected(old('room_type_id', $room->room_type_id) == $type->id)>{{ $type->name }} ({{ $type->code }})</option>@endforeach
    </select></div>
    <div><label>Room number *</label><input name="room_number" value="{{ old('room_number', $room->room_number) }}" required></div>
    <div><label>Floor</label><input name="floor" value="{{ old('floor', $room->floor) }}"></div>
    <div><label>Building / wing</label><input name="building" value="{{ old('building', $room->building) }}"></div>
    <div><label>Occupancy status</label><select name="occupancy_status">
        @foreach (\App\Modules\Rooms\Models\Room::OCCUPANCY_STATUSES as $s)<option @selected(old('occupancy_status', $room->occupancy_status ?? 'available') === $s)>{{ $s }}</option>@endforeach
    </select></div>
    <div><label>Housekeeping status</label><select name="housekeeping_status">
        @foreach (\App\Modules\Rooms\Models\Room::HOUSEKEEPING_STATUSES as $s)<option @selected(old('housekeeping_status', $room->housekeeping_status ?? 'inspected') === $s)>{{ $s }}</option>@endforeach
    </select></div>
    <div><label>Maintenance status</label><select name="maintenance_status">
        @foreach (['ok', 'out_of_order', 'under_maintenance'] as $s)<option @selected(old('maintenance_status', $room->maintenance_status ?? 'ok') === $s)>{{ $s }}</option>@endforeach
    </select></div>
    <div><label class="flex items-center gap-2 text-sm normal-case tracking-normal text-gray-800"><input type="checkbox" name="is_active" value="1" class="w-auto" @checked(old('is_active', $room->is_active ?? true))> Active (sellable)</label></div>
    <div class="sm:col-span-2"><label>Notes</label><textarea name="notes" rows="2">{{ old('notes', $room->notes) }}</textarea></div>
</div>
