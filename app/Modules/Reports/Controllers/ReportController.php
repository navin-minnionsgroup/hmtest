<?php

namespace App\Modules\Reports\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\TenantContext;
use App\Modules\Properties\Models\HotelProperty;
use App\Modules\Reports\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request): View
    {
        abort_unless(auth()->user()->hasPermission('reports.view'), 403);
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());
        $propertyId = TenantContext::$propertyId;
        $report = $this->reports->build($propertyId, $from, $to);
        $property = HotelProperty::withoutGlobalScopes()->find($propertyId);

        return view('reports.index', compact('report', 'from', 'to', 'property'));
    }

    public function export(Request $request): \Illuminate\Http\Response|StreamedResponse
    {
        abort_unless(auth()->user()->hasPermission('reports.view'), 403);
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());
        $format = $request->input('format', 'csv');
        $propertyId = TenantContext::$propertyId;
        $report = $this->reports->build($propertyId, $from, $to);
        $property = HotelProperty::withoutGlobalScopes()->find($propertyId);

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('reports.pdf', compact('report', 'property', 'from', 'to'))->setPaper('a4', 'landscape');

            return $pdf->download("hotel-report-{$from}-to-{$to}.pdf");
        }

        $rows = [
            ['Hotel OS Report', $property?->name ?? '', '', ''],
            ['Period', $from, $to, ''],
            ['Metric', 'Value', '', ''],
            ['Occupancy %', $report['occupancy_percent']],
            ['Sold nights', $report['sold_nights']],
            ['Available nights', $report['available_nights']],
            ['Room revenue (ex-tax)', $report['room_revenue']],
            ['Other revenue (ex-tax)', $report['other_revenue']],
            ['Total revenue (ex-tax)', $report['total_revenue']],
            ['ADR', $report['adr']],
            ['RevPAR', $report['revpar']],
            ['Reservations', $report['reservations_in_range']],
            ['Cancellations', $report['cancellations']],
            ['Cancellation %', $report['cancellation_percent']],
            ['No-shows', $report['no_shows']],
            ['Avg length of stay', $report['avg_length_of_stay']],
            ['Collections', $report['collections']],
            ['Refunds', $report['refunds']],
            ['Advances outstanding', $report['advances']],
            ['Balances outstanding', $report['outstanding']],
            ['Approved expenses', $report['expenses_approved_total']],
            ['GST taxable', $report['gst']['taxable']],
            ['CGST', $report['gst']['cgst']],
            ['SGST', $report['gst']['sgst']],
            ['IGST', $report['gst']['igst']],
            ['Total GST', $report['gst']['total_tax']],
            ['', '', '', ''],
            ['Revenue by source', 'Reservations', 'Revenue', ''],
        ];
        foreach ($report['by_source'] as $row) {
            $rows[] = [$row['source'], $row['reservations'], $row['revenue']];
        }
        $rows[] = ['', '', '', ''];
        $rows[] = ['Daily collections', 'Amount', '', ''];
        foreach ($report['collections_by_day'] as $row) {
            $rows[] = [$row['date'], $row['amount']];
        }

        $callback = function () use ($rows) {
            $out = fopen('php://output', 'w');
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        };

        return response()->streamDownload($callback, "hotel-report-{$from}-to-{$to}.csv", [
            'Content-Type' => 'text/csv',
        ]);
    }
}
