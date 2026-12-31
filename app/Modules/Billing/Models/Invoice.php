<?php

namespace App\Modules\Billing\Models;

use App\Modules\Core\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends BaseModel
{
    use SoftDeletes;

    public bool $propertyScoped = true;

    public const TYPES = ['tax_invoice', 'credit_note', 'debit_note', 'advance_receipt'];

    protected $fillable = [
        'tenant_id', 'property_id', 'folio_id', 'reservation_id', 'guest_id', 'payment_id',
        'original_invoice_id', 'invoice_number', 'invoice_type', 'financial_year', 'invoice_date',
        'supplier_name', 'supplier_gstin', 'supplier_state', 'customer_name', 'customer_gstin',
        'customer_state', 'place_of_supply', 'taxable_amount', 'cgst_amount', 'sgst_amount',
        'igst_amount', 'total_tax', 'grand_total', 'amount_paid', 'status', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return ['invoice_date' => 'date'];
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function folio()
    {
        return $this->belongsTo(Folio::class);
    }

    public function originalInvoice()
    {
        return $this->belongsTo(self::class, 'original_invoice_id');
    }

    public function notes()
    {
        return $this->hasMany(self::class, 'original_invoice_id');
    }

    /** Indian financial year (Apr–Mar) label, e.g. 2026-27. */
    public static function financialYearFor(\DateTimeInterface $date): string
    {
        $d = \Carbon\Carbon::instance(\DateTime::createFromInterface($date));
        $startYear = $d->month >= 4 ? $d->year : $d->year - 1;

        return $startYear.'-'.substr((string) ($startYear + 1), -2);
    }

    public function getBalanceAttribute(): float
    {
        return round((float) $this->grand_total - (float) $this->amount_paid, 2);
    }
}
