<?php

namespace App\Modules\Billing\Models;

use App\Modules\Core\Models\BaseModel;

class FolioItem extends BaseModel
{
    public bool $propertyScoped = true;

    protected $fillable = ['tenant_id', 'property_id', 'folio_id', 'item_type', 'description', 'quantity', 'unit_amount', 'amount', 'tax_amount', 'source_type', 'source_id', 'created_by'];

    public function folio()
    {
        return $this->belongsTo(Folio::class);
    }
}
