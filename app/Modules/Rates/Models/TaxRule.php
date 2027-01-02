<?php

namespace App\Modules\Rates\Models;

use App\Modules\Core\Models\BaseModel;

class TaxRule extends BaseModel
{
    public bool $propertyScoped = true;

    protected $fillable = [
        'tenant_id', 'property_id', 'name', 'tax_type', 'rate_percent', 'sac_code',
        'applies_to', 'amount_from', 'amount_to', 'effective_from', 'effective_to', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_to' => 'date',
            'is_active' => 'boolean',
            'rate_percent' => 'decimal:3',
            'amount_from' => 'decimal:2',
            'amount_to' => 'decimal:2',
        ];
    }
}
