<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Mail\InvoiceMail;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\InvoiceService;
use App\Modules\Properties\Models\HotelProperty;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceController extends Controller
{
    public function __construct(private InvoiceService $invoices) {}

    public function index(Request $request): View
    {
        abort_unless(auth()->user()->hasPermission('billing.view'), 403);
        $invoices = Invoice::with(['folio'])
            ->when($request->filled('type'), fn ($q) => $q->where('invoice_type', $request->input('type')))
            ->when($request->filled('search'), fn ($q) => $q->where('invoice_number', 'like', '%'.$request->input('search').'%'))
            ->latest('invoice_date')->paginate(15)->withQueryString();

        return view('billing.invoices.index', compact('invoices'));
    }

    public function show(Invoice $invoice): View
    {
        abort_unless(auth()->user()->hasPermission('billing.view'), 403);
        $invoice->load(['items', 'folio', 'originalInvoice', 'notes']);

        return view('billing.invoices.show', compact('invoice'));
    }

    public function print(Invoice $invoice): View
    {
        abort_unless(auth()->user()->hasPermission('billing.view'), 403);
        $property = HotelProperty::withoutGlobalScopes()->find($invoice->property_id);
        $invoice->load('items');

        return view('billing.invoices.print', compact('invoice', 'property'));
    }

    public function pdf(Invoice $invoice): \Illuminate\Http\Response
    {
        abort_unless(auth()->user()->hasPermission('billing.view'), 403);
        $property = HotelProperty::withoutGlobalScopes()->find($invoice->property_id);
        $invoice->load('items');
        $pdf = Pdf::loadView('billing.invoices.pdf', compact('invoice', 'property'))->setPaper('a4');

        $safeNumber = str_replace(['/', '\\'], '-', $invoice->invoice_number);

        return $pdf->stream("invoice-{$safeNumber}.pdf");
    }

    public function email(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('invoices.generate'), 403);
        $property = HotelProperty::withoutGlobalScopes()->find($invoice->property_id);
        $invoice->load('items');
        $to = $request->input('email') ?: $invoice->folio?->guest?->email;
        abort_unless($to, 422, 'No guest email on file. Provide an email address.');
        $pdfBinary = Pdf::loadView('billing.invoices.pdf', compact('invoice', 'property'))->output();
        Mail::to($to)->send(new InvoiceMail($invoice, $pdfBinary));

        return back()->with('status', "Invoice emailed to {$to}.");
    }

    public function creditNote(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('invoices.generate'), 403);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'max:500'],
        ]);
        $note = $this->invoices->creditNote($invoice, (float) $data['amount'], $data['reason'], auth()->id());

        return redirect()->route('invoices.show', $note)->with('status', "Credit note {$note->invoice_number} issued.");
    }

    public function debitNote(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('invoices.generate'), 403);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'max:500'],
        ]);
        $note = $this->invoices->debitNote($invoice, (float) $data['amount'], $data['reason'], auth()->id());

        return redirect()->route('invoices.show', $note)->with('status', "Debit note {$note->invoice_number} issued.");
    }

    public function advanceReceipt(Payment $payment): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('invoices.generate'), 403);
        $receipt = $this->invoices->advanceReceipt($payment, auth()->id());

        return redirect()->route('invoices.show', $receipt)->with('status', "Advance receipt {$receipt->invoice_number} generated.");
    }
}
