@extends('layouts.app', ['title' => 'Reports & analytics'])
@section('content')
    <form method="GET" class="mb-5 flex flex-wrap items-end gap-2">
        <div><label>From</label><input type="date" name="from" value="{{ $from }}"></div>
        <div><label>To</label><input type="date" name="to" value="{{ $to }}"></div>
        <button class="btn btn-primary">Generate report</button>
        <a href="{{ route('reports.export', ['format' => 'csv', 'from' => $from, 'to' => $to]) }}" class="btn btn-secondary">Export CSV (Excel)</a>
        <a href="{{ route('reports.export', ['format' => 'pdf', 'from' => $from, 'to' => $to]) }}" class="btn btn-secondary">Export PDF</a>
        <span class="pb-2 text-sm text-gray-500">{{ $property?->name }} · {{ $report['days'] }} day(s)</span>
    </form>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        @foreach ([
            ['Occupancy', $report['occupancy_percent'].'%', $report['sold_nights'].' / '.$report['available_nights'].' room-nights'],
            ['ADR', '₹'.number_format($report['adr'], 0), 'Room revenue ÷ sold nights'],
            ['RevPAR', '₹'.number_format($report['revpar'], 0), 'Room revenue ÷ available nights'],
            ['Room revenue', '₹'.number_format($report['room_revenue'], 0), 'Ex-tax, in period'],
            ['Total revenue', '₹'.number_format($report['total_revenue'], 0), 'Room + other (ex-tax)'],
            ['Reservations', $report['reservations_in_range'], 'Arrivals in period'],
            ['Cancellation rate', $report['cancellation_percent'].'%', $report['cancellations'].' cancelled · '.$report['no_shows'].' no-show'],
            ['Avg stay', $report['avg_length_of_stay'].' nights', 'Arrivals in period'],
            ['Collections', '₹'.number_format($report['collections'], 0), 'Refunds ₹'.number_format($report['refunds'], 0)],
            ['Outstanding / advances', '₹'.number_format($report['outstanding'], 0), 'Advances held ₹'.number_format($report['advances'], 0)],
        ] as [$label, $value, $hint])
            <div class="card p-4"><p class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">{{ $label }}</p><p class="mt-1.5 text-2xl font-bold">{{ $value }}</p><p class="text-xs text-gray-400">{{ $hint }}</p></div>
        @endforeach
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <div class="card p-5">
            <h3 class="mb-3 font-bold">Revenue by booking source</h3>
            @forelse ($report['by_source'] as $row)
                <div class="mb-2 flex items-center justify-between text-sm"><span>{{ $row['source'] }} <span class="text-gray-400">({{ $row['reservations'] }})</span></span><strong>₹{{ number_format($row['revenue'], 0) }}</strong></div>
                <div class="mb-3 h-2 rounded-full bg-gray-100"><div class="h-2 rounded-full bg-teal-600" style="width: {{ $report['by_source']->max('revenue') > 0 ? round($row['revenue'] / $report['by_source']->max('revenue') * 100) : 0 }}%"></div></div>
            @empty
                <p class="text-sm text-gray-500">No arrivals in this period.</p>
            @endforelse
            <p class="mt-3 border-t border-gray-100 pt-3 text-sm text-gray-500">OTA (AiOSELL) events in period: {{ $report['ota_events'] }} · AiOSELL reservations: {{ $report['ota_reservations'] }}</p>
        </div>

        <div class="card p-5">
            <h3 class="mb-3 font-bold">GST summary (tax invoices in period)</h3>
            <dl class="space-y-1.5 text-sm">
                <div class="flex justify-between"><dt class="text-gray-400">Taxable value</dt><dd>₹{{ number_format($report['gst']['taxable'], 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">CGST</dt><dd>₹{{ number_format($report['gst']['cgst'], 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">SGST</dt><dd>₹{{ number_format($report['gst']['sgst'], 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">IGST</dt><dd>₹{{ number_format($report['gst']['igst'], 2) }}</dd></div>
                <div class="flex justify-between border-t border-gray-100 pt-1.5 font-bold"><dt>Total tax</dt><dd>₹{{ number_format($report['gst']['total_tax'], 2) }}</dd></div>
            </dl>
            <h3 class="mb-2 mt-5 font-bold">Housekeeping</h3>
            @forelse ($report['housekeeping_by_status'] as $status => $count)
                <p class="text-sm">{{ ucfirst($status) }}: <strong>{{ $count }}</strong></p>
            @empty
                <p class="text-sm text-gray-500">No tasks in this period.</p>
            @endforelse
            <p class="mt-3 border-t border-gray-100 pt-3 text-sm">Approved expenses: <strong>₹{{ number_format($report['expenses_approved_total'], 2) }}</strong></p>
        </div>

        <div class="card p-5">
            <h3 class="mb-3 font-bold">Daily collections</h3>
            @forelse ($report['collections_by_day'] as $row)
                <div class="flex justify-between py-1 text-sm"><span>{{ \Carbon\Carbon::parse($row['date'])->format('d M Y') }}</span><strong>₹{{ number_format($row['amount'], 2) }}</strong></div>
            @empty
                <p class="text-sm text-gray-500">No collections in this period.</p>
            @endforelse
        </div>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        @foreach ([['Arrivals', $report['arrivals']], ['Departures', $report['departures']], ['In-house guests', $report['in_house']]] as [$title, $rows])
            <div class="card overflow-hidden">
                <div class="border-b border-gray-100 px-4 py-3 font-bold">{{ $title }} ({{ $rows->count() }})</div>
                <ul class="divide-y divide-gray-100 text-sm">
                    @forelse ($rows as $r)
                        <li class="px-4 py-2.5"><a class="font-semibold text-teal-700" href="{{ route('reservations.show', $r) }}">{{ $r->reservation_number }}</a> · {{ $r->guest?->full_name }}<span class="block text-xs text-gray-400">{{ $r->arrival_date->format('d M') }} → {{ $r->departure_date->format('d M Y') }} · {{ str_replace('_', ' ', $r->booking_status) }}</span></li>
                    @empty
                        <li class="px-4 py-4 text-gray-500">None.</li>
                    @endforelse
                </ul>
            </div>
        @endforeach
    </div>
@endsection
