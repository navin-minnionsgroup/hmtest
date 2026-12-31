@php $guest = $guest ?? new \App\Modules\Guests\Models\Guest; @endphp
<div class="grid gap-4 sm:grid-cols-2">
    <div><label>First name *</label><input name="first_name" value="{{ old('first_name', $guest->first_name) }}" required></div>
    <div><label>Last name</label><input name="last_name" value="{{ old('last_name', $guest->last_name) }}"></div>
    <div><label>Mobile</label><input name="mobile" value="{{ old('mobile', $guest->mobile) }}"></div>
    <div><label>Email</label><input type="email" name="email" value="{{ old('email', $guest->email) }}"></div>
    <div><label>Guest type</label><select name="guest_type">
        @foreach (['individual' => 'Individual', 'corporate' => 'Corporate', 'agent' => 'Travel agent'] as $v => $label)<option value="{{ $v }}" @selected(old('guest_type', $guest->guest_type ?? 'individual') === $v)>{{ $label }}</option>@endforeach
    </select></div>
    <div><label>Corporate affiliation</label><input name="corporate_affiliation" value="{{ old('corporate_affiliation', $guest->corporate_affiliation) }}"></div>
    <div class="sm:col-span-2"><label>Address</label><input name="address_line1" value="{{ old('address_line1', $guest->address_line1) }}"></div>
    <div><label>City</label><input name="city" value="{{ old('city', $guest->city) }}"></div>
    <div><label>State</label><input name="state" value="{{ old('state', $guest->state) }}"></div>
    <div><label>Country</label><input name="country" value="{{ old('country', $guest->country ?? 'India') }}"></div>
    <div><label>Nationality</label><input name="nationality" value="{{ old('nationality', $guest->nationality) }}"></div>
    <div><label>Date of birth (optional)</label><input type="date" name="date_of_birth" value="{{ old('date_of_birth', $guest->date_of_birth) }}"></div>
    <div class="sm:col-span-2"><label>Preferences</label><textarea name="preferences" rows="2" placeholder="High floor, eggless breakfast, late check-out…">{{ old('preferences', $guest->preferences) }}</textarea></div>
    <div class="sm:col-span-2"><label>Notes</label><textarea name="notes" rows="2">{{ old('notes', $guest->notes) }}</textarea></div>
</div>
