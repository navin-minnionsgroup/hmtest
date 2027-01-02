<?php

namespace App\Modules\Rates\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\TenantContext;
use App\Modules\Rates\Http\Requests\TaxRuleRequest;
use App\Modules\Rates\Models\TaxRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TaxRuleController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->hasPermission('rates.manage'), 403);
        $taxRules = TaxRule::latest('effective_from')->paginate(15);

        return view('rates.taxes.index', compact('taxRules'));
    }

    public function create(): View
    {
        abort_unless(auth()->user()->hasPermission('rates.manage'), 403);

        return view('rates.taxes.create');
    }

    public function store(TaxRuleRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['tax_type'] = $data['tax_type'] ?? 'gst';
        $data['is_active'] = $request->boolean('is_active', true);
        TaxRule::create(array_merge($data, [
            'tenant_id' => auth()->user()->tenant_id,
            'property_id' => TenantContext::$propertyId,
        ]));

        return redirect()->route('tax-rules.index')->with('status', 'Tax rule created.');
    }

    public function edit(TaxRule $taxRule): View
    {
        abort_unless(auth()->user()->hasPermission('rates.manage'), 403);

        return view('rates.taxes.edit', compact('taxRule'));
    }

    public function update(TaxRuleRequest $request, TaxRule $taxRule): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('rates.manage'), 403);
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $taxRule->update($data);

        return redirect()->route('tax-rules.index')->with('status', 'Tax rule updated.');
    }

    public function destroy(TaxRule $taxRule): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('rates.manage'), 403);
        $taxRule->delete();

        return redirect()->route('tax-rules.index')->with('status', 'Tax rule deleted.');
    }
}
