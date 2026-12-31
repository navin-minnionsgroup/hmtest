<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Models\CashierShift;
use App\Modules\Billing\Models\Folio;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\CashierShiftService;
use App\Modules\Billing\Services\FolioService;
use App\Modules\Billing\Services\InvoiceService;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Core\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function __construct(
        private FolioService $folios,
        private PaymentService $payments,
        private InvoiceService $invoices,
        private CashierShiftService $shifts,
    ) {}

    public function index(): View
    {
        abort_unless(auth()->user()->hasPermission('billing.view'), 403);
        $openFolios = Folio::with(['items', 'payments'])->where('status', 'open')->latest()->paginate(15);
        $todayCollections = Payment::where('status', 'success')->whereDate('created_at', today())->sum('amount');
        $todayRefunds = \App\Modules\Billing\Models\Refund::where('status', 'completed')->whereDate('created_at', today())->sum('amount');
        $openShift = $this->shifts->openShiftFor(TenantContext::$propertyId, auth()->id());
        $recentInvoices = Invoice::latest('invoice_date')->take(8)->get();
        // GST summary for the current financial year (tax invoices)
        $fy = Invoice::financialYearFor(now());
        $gst = Invoice::withoutGlobalScopes()
            ->where('property_id', TenantContext::$propertyId)->where('financial_year', $fy)
            ->where('invoice_type', 'tax_invoice')
            ->selectRaw('coalesce(sum(cgst_amount),0) as cgst, coalesce(sum(sgst_amount),0) as sgst, coalesce(sum(igst_amount),0) as igst, coalesce(sum(total_tax),0) as total_tax')
            ->first();

        return view('billing.index', compact('openFolios', 'todayCollections', 'todayRefunds', 'openShift', 'recentInvoices', 'gst', 'fy'));
    }

    public function folio(Folio $folio): View
    {
        abort_unless(auth()->user()->hasPermission('billing.view'), 403);
        $folio->load(['items', 'payments.refunds', 'refunds', 'invoices', 'ledger']);
        $payments = $folio->payments()->latest()->get();

        return view('billing.folio', compact('folio', 'payments'));
    }

    public function addCharge(Request $request, Folio $folio): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('billing.view'), 403);
        $data = $request->validate([
            'item_type' => ['required', Rule::in(['room_charge', 'food_charge', 'restaurant_charge', 'laundry', 'minibar', 'transport', 'extra_bed', 'service', 'other'])],
            'description' => ['required', 'string', 'max:200'],
            'quantity' => ['nullable', 'numeric', 'min:0.01'],
            'unit_amount' => ['required', 'numeric', 'min:0'],
        ]);
        $this->folios->addCharge(
            $folio, $data['item_type'], $data['description'],
            (float) ($data['quantity'] ?? 1), (float) $data['unit_amount'],
            $data['item_type'] === 'restaurant_charge' ? 'restaurant' : 'room',
            auth()->id()
        );

        return back()->with('status', 'Charge added to folio.');
    }

    public function recordPayment(Request $request, Folio $folio): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('payments.record'), 403);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', Rule::in(Payment::METHODS)],
            'reference' => ['nullable', 'string', 'max:120'],
        ]);
        $this->payments->record($folio, (float) $data['amount'], $data['payment_method'], $data['reference'] ?? null, auth()->id());

        return back()->with('status', 'Payment recorded.');
    }

    public function refund(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('refunds.approve'), 403);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'refund_method' => ['required', Rule::in(Payment::METHODS)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);
        $this->payments->refund($payment, (float) $data['amount'], $data['refund_method'], $data['reason'] ?? null, auth()->id(), auth()->id());

        return back()->with('status', 'Refund processed.');
    }

    public function generateInvoice(Folio $folio): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('invoices.generate'), 403);
        $invoice = $this->invoices->generateFromFolio($folio, auth()->id());

        return redirect()->route('invoices.show', $invoice)->with('status', "Invoice {$invoice->invoice_number} generated.");
    }

    public function payments(): View
    {
        abort_unless(auth()->user()->hasPermission('billing.view'), 403);
        $payments = Payment::with(['folio'])->latest()->paginate(20);

        return view('billing.payments', compact('payments'));
    }

    public function openShift(Request $request): RedirectResponse
    {
        $data = $request->validate(['opening_cash' => ['required', 'numeric', 'min:0']]);
        $shift = $this->shifts->open(auth()->user()->tenant_id, TenantContext::$propertyId, auth()->id(), (float) $data['opening_cash']);

        return back()->with('status', "Cashier shift #{$shift->id} opened.");
    }

    public function closeShift(Request $request, CashierShift $shift): RedirectResponse
    {
        abort_unless($shift->user_id === auth()->id() || auth()->user()->hasPermission('refunds.approve'), 403);
        $data = $request->validate([
            'closing_cash_counted' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $closed = $this->shifts->close($shift, (float) $data['closing_cash_counted'], $data['notes'] ?? null);

        return back()->with('status', "Shift closed. Expected ₹".number_format((float) $closed->expected_cash, 2).", counted ₹".number_format((float) $closed->closing_cash_counted, 2).', variance ₹'.number_format((float) $closed->variance, 2).'.');
    }

    public function shifts(): View
    {
        abort_unless(auth()->user()->hasPermission('billing.view'), 403);
        $shifts = CashierShift::with('user')->latest()->paginate(15);

        return view('billing.shifts', compact('shifts'));
    }
}
