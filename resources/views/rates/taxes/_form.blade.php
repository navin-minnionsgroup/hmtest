@php $taxRule = $taxRule ?? new \App\Modules\Rates\Models\TaxRule; @endphp
<div class="grid gap-4 sm:grid-cols-2">
    <div><label>Name *</label><input name="name" value="{{ old('name', $taxRule->name) }}" required placeholder="GST 12%"></div>
    <div><label>Tax type</label>
        <select name="tax_type">
            @foreach (['gst' => 'GST', 'vat' => 'VAT', 'service_charge' => 'Service charge'] as $value => $label)
                <option value="{{ $value }}" @selected(old('tax_type', $taxRule->tax_type ?? 'gst') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div><label>Rate % *</label><input type="number" step="0.001" name="rate_percent" value="{{ old('rate_percent', $taxRule->rate_percent ?? 0) }}" required></div>
    <div><label>SAC code</label><input name="sac_code" value="{{ old('sac_code', $taxRule->sac_code) }}" placeholder="996311" maxlength="16"></div>
    <div><label>Applies to *</label>
        <select name="applies_to">
            @foreach (['room' => 'Room', 'restaurant' => 'Restaurant', 'all' => 'All'] as $value => $label)
                <option value="{{ $value }}" @selected(old('applies_to', $taxRule->applies_to ?? 'room') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div><label>Effective from *</label><input type="date" name="effective_from" value="{{ old('effective_from', $taxRule->effective_from?->toDateString() ?? now()->toDateString()) }}" required></div>
    <div><label>Effective to</label><input type="date" name="effective_to" value="{{ old('effective_to', $taxRule->effective_to?->toDateString()) }}"></div>
    <div><label>Amount from (₹, slab)</label><input type="number" step="0.01" name="amount_from" value="{{ old('amount_from', $taxRule->amount_from) }}"></div>
    <div><label>Amount to (₹, slab)</label><input type="number" step="0.01" name="amount_to" value="{{ old('amount_to', $taxRule->amount_to) }}"></div>
    <label class="flex items-center gap-2 text-sm normal-case tracking-normal text-gray-800"><input type="checkbox" name="is_active" value="1" class="w-auto" @checked(old('is_active', $taxRule->is_active ?? true))> Active</label>
</div>
<p class="mt-3 text-xs text-gray-500">Slab amounts are evaluated per night at booking. Intra-state supply splits GST into CGST + SGST; inter-state is full IGST. Validate slabs with a qualified CA before production.</p>
