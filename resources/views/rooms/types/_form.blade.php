@php $roomType = $roomType ?? new \App\Modules\Rooms\Models\RoomType; @endphp
<div class="grid gap-4 sm:grid-cols-2">
    <div><label>Name *</label><input name="name" value="{{ old('name', $roomType->name) }}" required placeholder="Deluxe Room"></div>
    <div><label>Code *</label><input name="code" value="{{ old('code', $roomType->code) }}" required placeholder="DLX"></div>
    <div class="sm:col-span-2"><label>Description</label><textarea name="description" rows="2">{{ old('description', $roomType->description) }}</textarea></div>
    <div><label>Maximum occupancy</label><input type="number" name="max_occupancy" value="{{ old('max_occupancy', $roomType->max_occupancy ?? 2) }}"></div>
    <div><label>Base occupancy</label><input type="number" name="base_occupancy" value="{{ old('base_occupancy', $roomType->base_occupancy ?? 2) }}"></div>
    <div><label>Adult capacity</label><input type="number" name="adult_capacity" value="{{ old('adult_capacity', $roomType->adult_capacity ?? 2) }}"></div>
    <div><label>Child capacity</label><input type="number" name="child_capacity" value="{{ old('child_capacity', $roomType->child_capacity ?? 0) }}"></div>
    <div><label>Bed configuration</label><input name="bed_configuration" value="{{ old('bed_configuration', $roomType->bed_configuration) }}" placeholder="1 King Bed"></div>
    <div><label>Base rate (₹)</label><input type="number" step="0.01" name="base_rate" value="{{ old('base_rate', $roomType->base_rate ?? 0) }}"></div>
    <div><label>Extra adult charge (₹)</label><input type="number" step="0.01" name="extra_adult_charge" value="{{ old('extra_adult_charge', $roomType->extra_adult_charge ?? 0) }}"></div>
    <div><label>Extra child charge (₹)</label><input type="number" step="0.01" name="extra_child_charge" value="{{ old('extra_child_charge', $roomType->extra_child_charge ?? 0) }}"></div>
    <div><label class="flex items-center gap-2 text-sm normal-case tracking-normal text-gray-800"><input type="checkbox" name="is_active" value="1" class="w-auto" @checked(old('is_active', $roomType->is_active ?? true))> Active</label></div>
</div>
