<?php

namespace App\Modules\Billing\Models;

use App\Modules\Core\Models\BaseModel;

class Refund extends BaseModel
{
    public bool $propertyScoped = true;

    protected $fillable = [
        'tenant_id', 'property_id', 'payment_id', 'folio_id', 'invoice_id', 'refund_number',
        'amount', 'refund_method', 'reference', 'reason', 'status', 'approved_by', 'created_by',
    ];

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }
}
