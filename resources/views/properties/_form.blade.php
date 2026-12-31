@php $property = $property ?? new \App\Modules\Properties\Models\HotelProperty; $s = $property->settings; @endphp
<div class="grid gap-4 sm:grid-cols-2">
    <div><label>Property code *</label><input name="code" value="{{ old('code', $property->code) }}" required placeholder="SUN1"></div>
    <div><label>Hotel name *</label><input name="name" value="{{ old('name', $property->name) }}" required></div>
    <div><label>Legal name</label><input name="legal_name" value="{{ old('legal_name', $property->legal_name) }}"></div>
    <div><label>Status</label><select name="status"><option value="active" @selected(old('status', $property->status ?? 'active') === 'active')>Active</option><option value="inactive" @selected(old('status', $property->status) === 'inactive')>Inactive</option></select></div>
    <div class="sm:col-span-2"><label>Address line 1</label><input name="address_line1" value="{{ old('address_line1', $property->address_line1) }}"></div>
    <div class="sm:col-span-2"><label>Address line 2</label><input name="address_line2" value="{{ old('address_line2', $property->address_line2) }}"></div>
    <div><label>City</label><input name="city" value="{{ old('city', $property->city) }}"></div>
    <div><label>State</label><input name="state" value="{{ old('state', $property->state) }}"></div>
    <div><label>Country</label><input name="country" value="{{ old('country', $property->country ?? 'India') }}"></div>
    <div><label>PIN code</label><input name="pin_code" value="{{ old('pin_code', $property->pin_code) }}"></div>
    <div><label>Phone</label><input name="phone" value="{{ old('phone', $property->phone) }}"></div>
    <div><label>Email</label><input name="email" type="email" value="{{ old('email', $property->email) }}"></div>
    <div><label>Website</label><input name="website" value="{{ old('website', $property->website) }}"></div>
    <div><label>GSTIN</label><input name="gstin" value="{{ old('gstin', $property->gstin) }}" maxlength="20"></div>
    <div><label>PAN</label><input name="pan" value="{{ old('pan', $property->pan) }}" maxlength="16"></div>
    <div><label>Currency</label><input name="currency" value="{{ old('currency', $property->currency ?? 'INR') }}" maxlength="3"></div>
    <div><label>Timezone</label><input name="timezone" value="{{ old('timezone', $property->timezone ?? 'Asia/Kolkata') }}"></div>
    <div><label>Check-in time</label><input name="check_in_time" type="time" value="{{ old('check_in_time', $property->check_in_time ? substr($property->check_in_time, 0, 5) : '14:00') }}"></div>
    <div><label>Check-out time</label><input name="check_out_time" type="time" value="{{ old('check_out_time', $property->check_out_time ? substr($property->check_out_time, 0, 5) : '11:00') }}"></div>
    <div><label>Invoice prefix</label><input name="invoice_prefix" value="{{ old('invoice_prefix', $property->invoice_prefix ?? 'INV') }}"></div>
    <div><label>Registration details</label><input name="registration_details" value="{{ old('registration_details', $property->registration_details) }}"></div>
    <div><label>Early check-in charge (₹)</label><input name="settings[early_checkin_charge]" type="number" step="0.01" value="{{ old('settings.early_checkin_charge', $s?->early_checkin_charge ?? 0) }}"></div>
    <div><label>Late check-out charge (₹)</label><input name="settings[late_checkout_charge]" type="number" step="0.01" value="{{ old('settings.late_checkout_charge', $s?->late_checkout_charge ?? 0) }}"></div>
    <div><label>Default extra adult charge (₹)</label><input name="settings[extra_adult_charge_default]" type="number" step="0.01" value="{{ old('settings.extra_adult_charge_default', $s?->extra_adult_charge_default ?? 0) }}"></div>
    <div><label>Default extra child charge (₹)</label><input name="settings[extra_child_charge_default]" type="number" step="0.01" value="{{ old('settings.extra_child_charge_default', $s?->extra_child_charge_default ?? 0) }}"></div>
</div>
