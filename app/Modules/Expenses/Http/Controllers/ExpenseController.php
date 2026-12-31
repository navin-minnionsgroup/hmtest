<?php

namespace App\Modules\Expenses\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Models\Payment;
use App\Modules\Core\TenantContext;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Expenses\Models\ExpenseCategory;
use App\Modules\Expenses\Models\Vendor;
use App\Modules\Expenses\Services\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function __construct(private ExpenseService $service) {}

    public function index(Request $request): View
    {
        abort_unless(auth()->user()->hasPermission('expenses.manage'), 403);
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());

        $expenses = Expense::with(['category', 'vendor', 'creator'])
            ->when($request->filled('status'), fn ($q) => $q->where('approval_status', $request->input('status')))
            ->when($request->filled('category_id'), fn ($q) => $q->where('expense_category_id', $request->input('category_id')))
            ->whereBetween('expense_date', [$from, $to])
            ->latest('expense_date')->paginate(20)->withQueryString();

        $allInRange = Expense::whereBetween('expense_date', [$from, $to])->get();
        $summary = [
            'total' => round((float) $allInRange->sum(fn ($e) => (float) $e->amount + (float) $e->tax_amount), 2),
            'approved' => round((float) $allInRange->where('approval_status', 'approved')->sum(fn ($e) => (float) $e->amount + (float) $e->tax_amount), 2),
            'pending_count' => $allInRange->where('approval_status', 'pending')->count(),
            'by_category' => $allInRange->where('approval_status', 'approved')->groupBy(fn ($e) => $e->category?->name ?? 'Uncategorised')
                ->map(fn ($rows, $cat) => ['category' => $cat, 'amount' => round((float) $rows->sum(fn ($e) => (float) $e->amount + (float) $e->tax_amount), 2)])
                ->sortByDesc('amount')->values(),
        ];

        $categories = ExpenseCategory::where('is_active', true)->orderBy('name')->get();
        $vendors = Vendor::where('is_active', true)->orderBy('name')->get();

        return view('expenses.index', compact('expenses', 'categories', 'vendors', 'summary', 'from', 'to'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('expenses.manage'), 403);
        $data = $this->validateExpense($request);
        $receiptPath = null;
        if ($request->hasFile('receipt')) {
            $receiptPath = $request->file('receipt')->store("tenants/{$request->user()->tenant_id}/expenses", 'local');
        }
        Expense::create(array_merge($data, [
            'tenant_id' => auth()->user()->tenant_id, 'property_id' => TenantContext::$propertyId,
            'receipt_path' => $receiptPath, 'approval_status' => 'pending', 'created_by' => auth()->id(),
        ]));

        return back()->with('status', 'Expense recorded and awaiting approval.');
    }

    public function edit(Expense $expense): View
    {
        abort_unless(auth()->user()->hasPermission('expenses.manage'), 403);
        $categories = ExpenseCategory::where('is_active', true)->orderBy('name')->get();
        $vendors = Vendor::where('is_active', true)->orderBy('name')->get();

        return view('expenses.edit', compact('expense', 'categories', 'vendors'));
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('expenses.manage'), 403);
        abort_if($expense->approval_status === 'approved', 422, 'Approved expenses cannot be edited.');
        $data = $this->validateExpense($request);
        if ($request->hasFile('receipt')) {
            $data['receipt_path'] = $request->file('receipt')->store("tenants/{$request->user()->tenant_id}/expenses", 'local');
        }
        $expense->update($data);

        return redirect()->route('expenses.index')->with('status', 'Expense updated.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('expenses.manage'), 403);
        $expense->delete();

        return back()->with('status', 'Expense deleted.');
    }

    public function approve(Request $request, Expense $expense): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('expenses.approve'), 403);
        $this->service->approve($expense, auth()->id(), $request->input('note'));

        return back()->with('status', 'Expense approved.');
    }

    public function reject(Request $request, Expense $expense): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('expenses.approve'), 403);
        $this->service->reject($expense, auth()->id(), $request->input('note'));

        return back()->with('status', 'Expense rejected.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('expenses.manage'), 403);
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        ExpenseCategory::create(array_merge($data, ['tenant_id' => auth()->user()->tenant_id, 'is_active' => true]));

        return back()->with('status', 'Expense category created.');
    }

    public function storeVendor(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('expenses.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email'],
            'gstin' => ['nullable', 'string', 'max:20'],
        ]);
        Vendor::create(array_merge($data, [
            'tenant_id' => auth()->user()->tenant_id, 'property_id' => TenantContext::$propertyId, 'is_active' => true,
        ]));

        return back()->with('status', 'Vendor created.');
    }

    private function validateExpense(Request $request): array
    {
        return $request->validate([
            'expense_category_id' => ['nullable', 'exists:expense_categories,id'],
            'vendor_id' => ['nullable', 'exists:vendors,id'],
            'vendor_name' => ['nullable', 'string', 'max:160'],
            'expense_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', Rule::in(Payment::METHODS)],
            'reference_number' => ['nullable', 'string', 'max:120'],
            'receipt' => ['nullable', 'file', 'max:5120'],
        ]);
    }
}
