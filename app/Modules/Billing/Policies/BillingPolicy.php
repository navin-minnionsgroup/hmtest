<?php

namespace App\Modules\Billing\Policies;

use App\Models\User;
use App\Modules\Billing\Models\Folio;
use App\Modules\Billing\Models\Invoice;

class BillingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('billing.view');
    }

    public function viewFolio(User $user, ?Folio $folio = null): bool
    {
        return $user->hasPermission('billing.view');
    }

    public function payments(User $user): bool
    {
        return $user->hasPermission('payments.record');
    }

    public function refunds(User $user): bool
    {
        return $user->hasPermission('refunds.approve');
    }

    public function invoices(User $user): bool
    {
        return $user->hasPermission('invoices.generate');
    }

    public function viewInvoice(User $user, ?Invoice $invoice = null): bool
    {
        return $user->hasPermission('billing.view');
    }

    public function financialReports(User $user): bool
    {
        return $user->hasPermission('reports.financial.view');
    }
}
