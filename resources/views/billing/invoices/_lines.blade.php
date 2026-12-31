<table class="w-full text-sm">
    <thead><tr class="border-b border-gray-200 text-left text-gray-500">
        <th class="py-2 pr-2">Description</th><th class="py-2 pr-2">SAC</th><th class="py-2 pr-2 text-right">Qty</th>
        <th class="py-2 pr-2 text-right">Taxable</th><th class="py-2 pr-2 text-right">GST %</th>
        <th class="py-2 pr-2 text-right">CGST</th><th class="py-2 pr-2 text-right">SGST</th><th class="py-2 pr-2 text-right">IGST</th><th class="py-2 text-right">Total</th>
    </tr></thead>
    <tbody>
    @foreach ($invoice->items as $item)
        <tr class="border-b border-gray-100">
            <td class="py-2 pr-2">{{ $item->description }}</td><td class="py-2 pr-2">{{ $item->sac_code ?: '—' }}</td>
            <td class="py-2 pr-2 text-right">{{ $item->quantity }}</td>
            <td class="py-2 pr-2 text-right">₹{{ number_format((float) $item->taxable_amount, 2) }}</td>
            <td class="py-2 pr-2 text-right">{{ $item->gst_rate_percent }}%</td>
            <td class="py-2 pr-2 text-right">₹{{ number_format((float) $item->cgst_amount, 2) }}</td>
            <td class="py-2 pr-2 text-right">₹{{ number_format((float) $item->sgst_amount, 2) }}</td>
            <td class="py-2 pr-2 text-right">₹{{ number_format((float) $item->igst_amount, 2) }}</td>
            <td class="py-2 text-right font-semibold">₹{{ number_format((float) $item->line_total, 2) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
