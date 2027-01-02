<?php

namespace Database\Seeders;

use App\Modules\Rates\Models\RatePlan;
use App\Modules\Rates\Models\RatePlanPrice;
use App\Modules\Rates\Models\SeasonalRate;
use App\Modules\Rates\Models\TaxRule;
use App\Modules\Rooms\Models\RoomType;
use Illuminate\Database\Seeder;

class Phase7Seeder extends Seeder
{
    public function run(): void
    {
        $type = RoomType::withoutGlobalScopes()->where('code', 'DLX')->first();
        $plan = RatePlan::withoutGlobalScopes()->where('code', 'STD-DLX')->first();
        if (! $type || ! $plan) {
            return;
        }

        RatePlanPrice::withoutGlobalScopes()->updateOrCreate(
            ['property_id' => $plan->property_id, 'rate_plan_id' => $plan->id, 'room_type_id' => $type->id, 'valid_from' => '2026-01-01'],
            ['tenant_id' => $plan->tenant_id, 'valid_to' => null, 'amount' => 3500]
        );

        SeasonalRate::withoutGlobalScopes()->updateOrCreate(
            ['property_id' => $plan->property_id, 'rate_plan_id' => $plan->id, 'name' => 'Festive peak'],
            [
                'tenant_id' => $plan->tenant_id, 'starts_on' => '2027-12-20', 'ends_on' => '2027-12-31',
                'adjustment_percent' => 25,
            ]
        );

        TaxRule::withoutGlobalScopes()->updateOrCreate(
            ['property_id' => $plan->property_id, 'name' => 'GST 12%'],
            [
                'tenant_id' => $plan->tenant_id, 'tax_type' => 'gst', 'rate_percent' => 12,
                'sac_code' => '996311', 'applies_to' => 'room', 'amount_from' => null, 'amount_to' => null,
                'effective_from' => '2026-01-01', 'effective_to' => null, 'is_active' => true,
            ]
        );
    }
}
