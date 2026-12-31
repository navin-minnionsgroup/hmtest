<?php

namespace App\Modules\Billing\Models;

use App\Modules\Core\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class Folio extends BaseModel
{
    use SoftDeletes;

    public bool $propertyScoped = true;

    protected $fillable = ['tenant_id', 'property_id', 'reservation_id', 'guest_id', 'folio_number', 'status', 'balance_amount'];

    public function items()
    {
        return $this->hasMany(FolioItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class);
    }

    public function ledger()
    {
        return $this->hasMany(FinancialTransaction::class)->latest('transaction_date');
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function recalculateBalance(): void
    {
        $charges = (float) $this->items()->sum('amount');
        $paid = (float) $this->payments()->where('status', 'success')->sum('amount');
        $refunded = (float) $this->refunds()->where('status', 'completed')->sum('amount');
        $this->update(['balance_amount' => round($charges - $paid + $refunded, 2)]);
    }
}
