<?php

namespace App\Modules\Billing\Models;

use App\Modules\Core\Models\BaseModel;

class InvoiceItem extends BaseModel
{
    public bool $propertyScoped = true;

    protected $fillable = [
        'tenant_id', 'property_id', 'invoice_id', 'folio_item_id', 'description', 'sac_code',
        'quantity', 'unit_amount', 'taxable_amount', 'gst_rate_percent', 'cgst_amount',
        'sgst_amount', 'igst_amount', 'line_total',
    ];
}
