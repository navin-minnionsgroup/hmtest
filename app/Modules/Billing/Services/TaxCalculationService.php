<?php

namespace App\Modules\Billing\Services;

use App\Modules\Rates\Models\TaxRule;
use Carbon\Carbon;

/**
 * Configurable, effective-dated GST calculation (spec §15).
 * No tax rates are hardcoded — everything comes from tax_rules.
 * Intra-state supply splits GST into CGST + SGST; inter-state is full IGST.
 * NOTE: validate slabs/treatment with a qualified CA before production.
 */
class TaxCalculationService
{
    /**
     * @return array{rate_percent: float, sac_code: ?string, taxable: float, cgst: float, sgst: float, igst: float, total_tax: float, line_total: float}|null
     */
    public function calculateLine(int $propertyId, float $taxableAmount, $date, bool $interState, string $appliesTo = 'room'): ?array
    {
        $rule = $this->findRule($propertyId, $taxableAmount, $date, $appliesTo);
        if (! $rule) {
            return null;
        }
        $rate = (float) $rule->rate_percent;
        $tax = round($taxableAmount * $rate / 100, 2);

        return [
            'rate_percent' => $rate,
            'sac_code' => $rule->sac_code,
            'taxable' => round($taxableAmount, 2),
            'cgst' => $interState ? 0.0 : round($tax / 2, 2),
            'sgst' => $interState ? 0.0 : round($tax - round($tax / 2, 2), 2),
            'igst' => $interState ? $tax : 0.0,
            'total_tax' => $tax,
            'line_total' => round($taxableAmount + $tax, 2),
        ];
    }

    public function findRule(int $propertyId, float $amount, $date, string $appliesTo = 'room'): ?TaxRule
    {
        $dateStr = Carbon::parse($date)->toDateString();

        return TaxRule::withoutGlobalScopes()
            ->where('property_id', $propertyId)
            ->where('is_active', true)
            ->whereIn('applies_to', [$appliesTo, 'all'])
            ->whereDate('effective_from', '<=', $dateStr)
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $dateStr))
            ->where(fn ($q) => $q->whereNull('amount_from')->orWhere('amount_from', '<=', $amount))
            ->where(fn ($q) => $q->whereNull('amount_to')->orWhere('amount_to', '>=', $amount))
            ->orderByDesc('amount_from')
            ->first();
    }

    /** Split an already-known total tax amount into CGST/SGST or IGST. */
    public function splitTax(float $taxable, float $totalTax, bool $interState): array
    {
        if ($interState) {
            return ['cgst' => 0.0, 'sgst' => 0.0, 'igst' => round($totalTax, 2)];
        }
        $cgst = round($totalTax / 2, 2);

        return ['cgst' => $cgst, 'sgst' => round($totalTax - $cgst, 2), 'igst' => 0.0];
    }

    public static function isInterState(?string $propertyState, ?string $customerState): bool
    {
        if (! $propertyState || ! $customerState) {
            return false;
        }

        return strcasecmp(trim($propertyState), trim($customerState)) !== 0;
    }
}
