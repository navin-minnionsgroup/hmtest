@extends('layouts.app', ['title' => $invoice->invoice_number])
@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-2">
        <div class="flex-1">
            <h2 class="text-xl font-bold">{{ $invoice->invoice_number }} <span class="badge ml-2 bg-teal-100 text-teal-800">{{ str_replace('_', ' ', $invoice->invoice_type) }} · {{ $invoice->status }}</span></h2>
            <p class="text-sm text-gray-500">{{ $invoice->invoice_date->format('d M Y') }} · FY {{ $invoice->financial_year }} @if ($invoice->folio)· Folio <a class="text-teal-700" href="{{ route('billing.folio', $invoice->folio) }}">{{ $invoice->folio->folio_number }}</a>@endif</p>
        </div>
        <a href="{{ route('invoices.print', $invoice) }}" target="_blank" class="btn btn-secondary">Print</a>
        <a href="{{ route('invoices.pdf', $invoice) }}" class="btn btn-secondary">PDF</a>
        <a href="{{ route('invoices.index') }}" class="btn btn-secondary">← All invoices</a>
    </div>

    <div class="card p-6">
        <div class="mb-5 grid gap-4 sm:grid-cols-2 text-sm">
            <div><p class="font-bold">Supplier</p><p>{{ $invoice->supplier_name }}<br>GSTIN: {{ $invoice->supplier_gstin ?: '—' }}<br>{{ $invoice->supplier_state }}</p></div>
            <div><p class="font-bold">Customer / Place of supply</p><p>{{ $invoice->customer_name }}<br>GSTIN: {{ $invoice->customer_gstin ?: '—' }}<br>{{ $invoice->place_of_supply }}</p></div>
        </div>
        @include('billing.invoices._lines')
        <div class="mt-4 flex justify-end">
            <dl class="w-72 space-y-1 text-sm">
                <div class="flex justify-between"><dt class="text-gray-400">Taxable</dt><dd>₹{{ number_format((float) $invoice->taxable_amount, 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">CGST</dt><dd>₹{{ number_format((float) $invoice->cgst_amount, 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">SGST</dt><dd>₹{{ number_format((float) $invoice->sgst_amount, 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">IGST</dt><dd>₹{{ number_format((float) $invoice->igst_amount, 2) }}</dd></div>
                <div class="flex justify-between border-t border-gray-200 pt-2 font-bold"><dt>Grand total</dt><dd>₹{{ number_format((float) $invoice->grand_total, 2) }}</dd></div>
                <div class="flex justify-between text-gray-500"><dt>Paid</dt><dd>₹{{ number_format((float) $invoice->amount_paid, 2) }}</dd></div>
            </dl>
        </div>
        @if ($invoice->notes)<p class="mt-3 text-sm text-gray-500">{{ $invoice->notes }}</p>@endif
        @if ($invoice->originalInvoice)<p class="mt-2 text-sm">Note against <a class="text-teal-700" href="{{ route('invoices.show', $invoice->originalInvoice) }}">{{ $invoice->originalInvoice->invoice_number }}</a></p>@endif
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <form method="POST" action="{{ route('invoices.email', $invoice) }}" class="card space-y-2 p-4">
            @csrf
            <p class="font-bold">Email invoice</p>
            <input name="email" type="email" placeholder="Guest email (blank = on file)">
            <button class="btn btn-secondary btn-sm w-full">Send with PDF</button>
        </form>
        @if ($invoice->invoice_type === 'tax_invoice' && auth()->user()->hasPermission('invoices.generate'))
            <form method="POST" action="{{ route('invoices.credit-note', $invoice) }}" class="card space-y-2 p-4" onsubmit="return confirm('Issue credit note?')">
                @csrf<p class="font-bold">Credit note</p>
                <input type="number" step="0.01" name="amount" required min="0.01" placeholder="Taxable amount ₹">
                <input name="reason" required placeholder="Reason">
                <button class="btn btn-danger btn-sm w-full">Issue credit note</button>
            </form>
            <form method="POST" action="{{ route('invoices.debit-note', $invoice) }}" class="card space-y-2 p-4" onsubmit="return confirm('Issue debit note?')">
                @csrf<p class="font-bold">Debit note</p>
                <input type="number" step="0.01" name="amount" required min="0.01" placeholder="Taxable amount ₹">
                <input name="reason" required placeholder="Reason">
                <button class="btn btn-secondary btn-sm w-full">Issue debit note</button>
            </form>
        @endif
    </div>
    @if ($invoice->notes()->count())
        <div class="card mt-4 p-5"><h3 class="mb-2 font-bold">Notes issued against this invoice</h3>
            @foreach ($invoice->notes as $note)<p class="text-sm"><a class="text-teal-700" href="{{ route('invoices.show', $note) }}">{{ $note->invoice_number }}</a> · ₹{{ number_format((float) $note->grand_total, 2) }} · {{ $note->notes }}</p>@endforeach
        </div>
    @endif
@endsection
