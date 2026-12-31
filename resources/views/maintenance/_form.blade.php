@php $ticket = $ticket ?? new \App\Modules\Maintenance\Models\MaintenanceTicket; @endphp
<div class="grid gap-4 sm:grid-cols-2">
    <div><label>Title *</label><input name="title" value="{{ old('title', $ticket->title) }}" required placeholder="AC not cooling in 204"></div>
    <div><label>Priority *</label><select name="priority" required>
        @foreach (\App\Modules\Maintenance\Models\MaintenanceTicket::PRIORITIES as $p)<option @selected(old('priority', $ticket->priority ?? 'medium') === $p)>{{ $p }}</option>@endforeach
    </select></div>
    <div><label>Room</label><select name="room_id"><option value="">General / no room</option>
        @foreach ($rooms as $room)<option value="{{ $room->id }}" @selected(old('room_id', $ticket->room_id) == $room->id)>{{ $room->room_number }} · {{ $room->roomType?->name }}</option>@endforeach</select></div>
    <div><label>Category</label><select name="maintenance_category_id"><option value="">—</option>
        @foreach ($categories as $cat)<option value="{{ $cat->id }}" @selected(old('maintenance_category_id', $ticket->maintenance_category_id) == $cat->id)>{{ $cat->name }}</option>@endforeach</select></div>
    <div><label>Assigned to</label><select name="assigned_to"><option value="">Unassigned</option>
        @foreach ($staff as $member)<option value="{{ $member->id }}" @selected(old('assigned_to', $ticket->assigned_to) == $member->id)>{{ $member->name }}</option>@endforeach</select></div>
    <div><label>Status</label><select name="status">
        @foreach (\App\Modules\Maintenance\Models\MaintenanceTicket::STATUSES as $s)<option @selected(old('status', $ticket->status ?? 'open') === $s)>{{ $s }}</option>@endforeach
    </select></div>
    <div class="sm:col-span-2"><label>Work description *</label><textarea name="description" rows="3" required>{{ old('description', $ticket->description) }}</textarea></div>
    <div><label>Parts cost (₹)</label><input type="number" step="0.01" min="0" name="parts_cost" value="{{ old('parts_cost', $ticket->parts_cost ?? 0) }}"></div>
    <div><label>Labour cost (₹)</label><input type="number" step="0.01" min="0" name="labour_cost" value="{{ old('labour_cost', $ticket->labour_cost ?? 0) }}"></div>
    @if (! $ticket->exists)
        <label class="flex items-center gap-2 text-sm normal-case tracking-normal text-gray-800 sm:col-span-2"><input type="checkbox" name="room_out_of_order" value="1" class="w-auto"> Take the room out of order (removes it from saleable inventory until restored)</label>
    @endif
    <div class="sm:col-span-2"><label>Attachments (photos, invoices)</label><input type="file" name="attachments[]" multiple accept="image/*,.pdf"></div>
</div>
