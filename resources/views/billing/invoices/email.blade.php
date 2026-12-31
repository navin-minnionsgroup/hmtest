<p>Dear {{ $invoice->customer_name ?: 'Guest' }},</p>
<p>Please find attached {{ strtolower(str_replace('_', ' ', $invoice->invoice_type)) }} <strong>{{ $invoice->invoice_number }}</strong> from {{ $invoice->supplier_name }} for ₹{{ number_format((float) $invoice->grand_total, 2) }}.</p>
<p>Thank you for staying with us.</p>
<p>{{ $invoice->supplier_name }}</p>
