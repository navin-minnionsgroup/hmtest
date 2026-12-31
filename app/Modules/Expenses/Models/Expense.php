<?php

namespace App\Modules\Expenses\Models;

use App\Models\User;
use App\Modules\Core\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends BaseModel
{
    use SoftDeletes;

    public bool $propertyScoped = true;

    protected $fillable = [
        'tenant_id', 'property_id', 'expense_category_id', 'vendor_id', 'vendor_name', 'expense_date',
        'description', 'amount', 'tax_amount', 'payment_method', 'reference_number', 'receipt_path',
        'approval_status', 'approved_by', 'approved_at', 'approval_note', 'created_by',
    ];

    protected function casts(): array
    {
        return ['expense_date' => 'date', 'approved_at' => 'datetime'];
    }

    public function category()
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function getTotalWithTaxAttribute(): float
    {
        return round((float) $this->amount + (float) $this->tax_amount, 2);
    }
}
