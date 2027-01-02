@php $plan = $plan ?? new \App\Modules\Rates\Models\RatePlan; @endphp
<div class="grid gap-4 sm:grid-cols-2">
    <div><label>Name *</label><input name="name" value="{{ old('name', $plan->name) }}" required placeholder="Standard Rate"></div>
    <div><label>Code *</label><input name="code" value="{{ old('code', $plan->code) }}" required placeholder="STD-DLX"></div>
    <div><label>Room category</label>
        <select name="room_type_id">
            <option value="">— Any / set per price row —</option>
            @foreach ($roomTypes as $type)
                <option value="{{ $type->id }}" @selected((int) old('room_type_id', $plan->room_type_id) === $type->id)>{{ $type->name }} ({{ $type->code }})</option>
            @endforeach
        </select>
    </div>
    <div><label>Meal plan</label>
        <select name="meal_plan">
            @foreach (['room_only' => 'Room only', 'bed_and_breakfast' => 'Bed & breakfast', 'half_board' => 'Half board', 'full_board' => 'Full board', 'all_inclusive' => 'All inclusive'] as $value => $label)
                <option value="{{ $value }}" @selected(old('meal_plan', $plan->meal_plan ?? 'room_only') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="sm:col-span-2"><label>Cancellation policy</label><textarea name="cancellation_policy" rows="2">{{ old('cancellation_policy', $plan->cancellation_policy) }}</textarea></div>
    <label class="flex items-center gap-2 text-sm normal-case tracking-normal text-gray-800"><input type="checkbox" name="is_refundable" value="1" class="w-auto" @checked(old('is_refundable', $plan->is_refundable ?? true))> Refundable</label>
    <label class="flex items-center gap-2 text-sm normal-case tracking-normal text-gray-800"><input type="checkbox" name="is_active" value="1" class="w-auto" @checked(old('is_active', $plan->is_active ?? true))> Active</label>
</div>
