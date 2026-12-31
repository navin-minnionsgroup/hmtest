<?php

namespace App\Modules\Billing\Models;

use App\Models\User;
use App\Modules\Core\Models\BaseModel;

class CashierShift extends BaseModel
{
    public bool $propertyScoped = true;

    protected $fillable = [
        'tenant_id', 'property_id', 'user_id', 'status', 'opened_at', 'closed_at',
        'opening_cash', 'closing_cash_counted', 'expected_cash', 'cash_sales', 'cash_refunds', 'notes',
    ];

    protected function casts(): array
    {
        return ['opened_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function getVarianceAttribute(): ?float
    {
        return $this->closing_cash_counted === null || $this->expected_cash === null
            ? null
            : round((float) $this->closing_cash_counted - (float) $this->expected_cash, 2);
    }
}
