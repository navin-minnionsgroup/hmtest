<?php

namespace App\Modules\Billing\Models;

use App\Modules\Core\Models\BaseModel;

class Payment extends BaseModel
{
    public bool $propertyScoped = true;

    public const METHODS = ['cash', 'upi', 'credit_card', 'debit_card', 'bank_transfer', 'payment_gateway', 'corporate_credit'];

    protected $fillable = [
        'tenant_id', 'property_id', 'reservation_id', 'folio_id', 'invoice_id', 'cashier_shift_id',
        'payment_number', 'payment_method', 'gateway', 'amount', 'reference', 'gateway_txn_id', 'status', 'recorded_by',
    ];

    public function refunds()
    {
        return $this->hasMany(Refund::class);
    }

    public function getRefundedAmountAttribute(): float
    {
        return (float) $this->refunds()->where('status', 'completed')->sum('amount');
    }

    public function folio()
    {
        return $this->belongsTo(Folio::class);
    }

    public function shift()
    {
        return $this->belongsTo(CashierShift::class, 'cashier_shift_id');
    }
}
