<?php

namespace App\Modules\Billing\Models;

use App\Modules\Core\Models\BaseModel;
use RuntimeException;

/**
 * Immutable ledger entry (spec §14). Corrections are made with reversal
 * entries — rows can never be edited or deleted.
 */
class FinancialTransaction extends BaseModel
{
    public bool $propertyScoped = true;

    protected $fillable = [
        'tenant_id', 'property_id', 'transaction_number', 'folio_id', 'invoice_id', 'payment_id',
        'folio_item_id', 'refund_id', 'reverses_transaction_id', 'transaction_type', 'amount',
        'payment_method', 'reference', 'transaction_date', 'created_by',
    ];

    protected function casts(): array
    {
        return ['transaction_date' => 'datetime'];
    }

    protected static function booted(): void
    {
        parent::booted();
        static::updating(fn () => throw new RuntimeException('Financial transactions are immutable. Use a reversal entry instead.'));
        static::deleting(fn () => throw new RuntimeException('Financial transactions are immutable. Use a reversal entry instead.'));
    }

    public static function nextNumber(): string
    {
        return 'TXN-'.now()->format('Ymd').'-'.str_pad((string) (static::withoutGlobalScopes()->count() + 1), 6, '0', STR_PAD_LEFT);
    }
}
