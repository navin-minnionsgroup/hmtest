@php $expense = $expense ?? new \App\Modules\Expenses\Models\Expense; @endphp
<div class="grid gap-4 sm:grid-cols-2">
    <div><label>Category</label><select name="expense_category_id"><option value="">—</option>
        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('expense_category_id', $expense->expense_category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div><label>Vendor (saved)</label><select name="vendor_id"><option value="">— free text below —</option>
        @foreach ($vendors as $v)<option value="{{ $v->id }}" @selected(old('vendor_id', $expense->vendor_id) == $v->id)>{{ $v->name }}</option>@endforeach</select></div>
    <div><label>Vendor name (free text)</label><input name="vendor_name" value="{{ old('vendor_name', $expense->vendor_name) }}"></div>
    <div><label>Date *</label><input type="date" name="expense_date" value="{{ old('expense_date', $expense->expense_date?->toDateString() ?? now()->toDateString()) }}" required></div>
    <div class="sm:col-span-2"><label>Description *</label><input name="description" value="{{ old('description', $expense->description) }}" required></div>
    <div><label>Amount (ex-tax) *</label><input type="number" step="0.01" name="amount" value="{{ old('amount', $expense->amount) }}" required></div>
    <div><label>Tax amount</label><input type="number" step="0.01" name="tax_amount" value="{{ old('tax_amount', $expense->tax_amount ?? 0) }}"></div>
    <div><label>Payment method</label><select name="payment_method">
        @foreach (\App\Modules\Billing\Models\Payment::METHODS as $m)<option value="{{ $m }}" @selected(old('payment_method', $expense->payment_method ?? 'cash') === $m)>{{ str_replace('_', ' ', $m) }}</option>@endforeach</select></div>
    <div><label>Reference number</label><input name="reference_number" value="{{ old('reference_number', $expense->reference_number) }}"></div>
    <div class="sm:col-span-2"><label>Receipt attachment</label><input type="file" name="receipt" accept="image/*,.pdf">
        @if ($expense->receipt_path)<p class="mt-1 text-xs text-gray-400">Current: {{ $expense->receipt_path }}</p>@endif</div>
</div>
