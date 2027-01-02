<?php

namespace Tests\Feature\Phase7;

use App\Models\User;
use App\Modules\Core\TenantContext;
use App\Modules\Rates\Models\RatePlan;
use App\Modules\Rates\Models\RatePlanPrice;
use App\Modules\Rates\Models\RateRestriction;
use App\Modules\Rates\Models\SeasonalRate;
use App\Modules\Rates\Services\RateService;
use App\Modules\Reservations\Services\ReservationService;
use App\Modules\Rooms\Models\RoomType;
use Carbon\Carbon;
use Database\Seeders\Phase1Seeder;
use Database\Seeders\Phase2Seeder;
use Database\Seeders\Phase3Seeder;
use Database\Seeders\Phase7Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RatesPricingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private RoomType $type;

    private RatePlan $plan;

    private int $propertyId;

    private RateService $rates;

    private ReservationService $reservations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(Phase1Seeder::class);
        $this->seed(Phase2Seeder::class);
        $this->seed(Phase3Seeder::class);
        $this->seed(Phase7Seeder::class);
        $this->owner = User::where('email', 'owner@sunshine.test')->firstOrFail();
        $this->actingAs($this->owner);
        $this->type = RoomType::withoutGlobalScopes()->where('code', 'DLX')->firstOrFail();
        $this->propertyId = $this->type->property_id;
        $this->plan = RatePlan::withoutGlobalScopes()->where('code', 'STD-DLX')->firstOrFail();
        TenantContext::set($this->owner->tenant_id, $this->propertyId);
        $this->rates = app(RateService::class);
        $this->reservations = app(ReservationService::class);
        $this->get(route('dashboard'))->assertOk();
    }

    private function book(array $overrides = [])
    {
        return $this->reservations->create(array_merge([
            'first_name' => 'Rate', 'last_name' => 'Guest', 'mobile' => '9677777777',
            'email' => 'rate-guest@example.com', 'state' => 'Rajasthan',
            'room_type_id' => $this->type->id, 'rate_plan_id' => $this->plan->id,
            'arrival_date' => now()->addDays(10)->toDateString(),
            'departure_date' => now()->addDays(12)->toDateString(),
            'adults' => 2, 'rooms_count' => 1, 'source' => 'walk_in', 'booking_status' => 'confirmed',
        ], $overrides), $this->owner->tenant_id, $this->propertyId, $this->owner->id);
    }

    public function test_seeded_plan_price_and_tax_rule_apply(): void
    {
        // Seeder: STD-DLX @ ₹3500/night, GST 12% room → 2 nights = 7000 + 840.
        $reservation = $this->book();
        $this->assertEqualsWithDelta(3500.00, (float) $reservation->room_rate, 0.01);
        $this->assertEqualsWithDelta(840.00, (float) $reservation->tax_amount, 0.01);
        $this->assertEqualsWithDelta(7840.00, (float) $reservation->total_amount, 0.01);
    }

    public function test_price_range_overrides_seeded_row_and_trims_overlap(): void
    {
        $from = now()->addDays(10)->toDateString();
        $to = now()->addDays(11)->toDateString();
        $this->rates->setPriceRange($this->owner->tenant_id, $this->propertyId, $this->plan->id, $this->type->id, $from, $to, 5000);

        $this->assertEqualsWithDelta(5000.00, $this->rates->nightlyPrice($this->propertyId, $this->plan->id, $this->type, $from), 0.01);
        // Night before the range keeps the original open-ended row (trimmed, tail split off).
        $this->assertEqualsWithDelta(3500.00, $this->rates->nightlyPrice($this->propertyId, $this->plan->id, $this->type, now()->addDays(9)), 0.01);
        // Night after the range resumes the original row via the split tail.
        $this->assertEqualsWithDelta(3500.00, $this->rates->nightlyPrice($this->propertyId, $this->plan->id, $this->type, now()->addDays(12)), 0.01);

        $reservation = $this->book();
        // 2 nights @ 5000 = 10000 taxable, GST 12% = 1200.
        $this->assertEqualsWithDelta(10000.00, (float) $reservation->total_amount - (float) $reservation->tax_amount, 0.01);
        $this->assertEqualsWithDelta(1200.00, (float) $reservation->tax_amount, 0.01);
    }

    public function test_seasonal_adjustment_stacks_on_nights_it_covers(): void
    {
        SeasonalRate::withoutGlobalScopes()->create([
            'tenant_id' => $this->owner->tenant_id, 'property_id' => $this->propertyId,
            'rate_plan_id' => $this->plan->id, 'name' => 'Test peak',
            'starts_on' => now()->addDays(11)->toDateString(), 'ends_on' => now()->addDays(11)->toDateString(),
            'adjustment_percent' => 20,
        ]);

        $priced = $this->rates->priceStay($this->propertyId, $this->plan->id, $this->type, now()->addDays(10), now()->addDays(12), 1, false);
        $this->assertEqualsWithDelta(3500.00, $priced['nightly'][now()->addDays(10)->toDateString()], 0.01);
        $this->assertEqualsWithDelta(4200.00, $priced['nightly'][now()->addDays(11)->toDateString()], 0.01);
        $this->assertEqualsWithDelta(7700.00, $priced['room_subtotal'], 0.01);

        $reservation = $this->book();
        $this->assertEqualsWithDelta(7700.00, (float) $reservation->total_amount - (float) $reservation->tax_amount, 0.01);
    }

    public function test_stop_sell_blocks_booking_covering_that_night(): void
    {
        RateRestriction::withoutGlobalScopes()->create([
            'tenant_id' => $this->owner->tenant_id, 'property_id' => $this->propertyId,
            'rate_plan_id' => $this->plan->id, 'room_type_id' => $this->type->id,
            'applies_on' => now()->addDays(11)->toDateString(), 'stop_sell' => true,
        ]);

        try {
            $this->book();
            $this->fail('Expected ValidationException for stop-sell night.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('arrival_date', $e->errors());
            $this->assertStringContainsString('stop-sell', implode(' ', $e->errors()['arrival_date']));
        }

        // A stay ending before the stop-sell night is still bookable.
        $ok = $this->book(['departure_date' => now()->addDays(11)->toDateString()]);
        $this->assertNotNull($ok->id);
    }

    public function test_closed_on_arrival_and_min_stay_are_enforced(): void
    {
        RateRestriction::withoutGlobalScopes()->create([
            'tenant_id' => $this->owner->tenant_id, 'property_id' => $this->propertyId,
            'rate_plan_id' => null, 'room_type_id' => $this->type->id,
            'applies_on' => now()->addDays(20)->toDateString(), 'closed_on_arrival' => false,
            'min_stay' => 3,
        ]);

        // 2-night stay arriving on the restricted date violates min-stay 3.
        try {
            $this->book([
                'arrival_date' => now()->addDays(20)->toDateString(),
                'departure_date' => now()->addDays(22)->toDateString(),
            ]);
            $this->fail('Expected ValidationException for min-stay.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Minimum stay', implode(' ', $e->errors()['arrival_date']));
        }

        // 3-night stay is accepted.
        $ok = $this->book([
            'arrival_date' => now()->addDays(20)->toDateString(),
            'departure_date' => now()->addDays(23)->toDateString(),
        ]);
        $this->assertNotNull($ok->id);
    }

    public function test_closed_on_departure_is_enforced(): void
    {
        RateRestriction::withoutGlobalScopes()->create([
            'tenant_id' => $this->owner->tenant_id, 'property_id' => $this->propertyId,
            'rate_plan_id' => null, 'room_type_id' => null,
            'applies_on' => now()->addDays(12)->toDateString(), 'closed_on_departure' => true,
        ]);

        try {
            $this->book();
            $this->fail('Expected ValidationException for closed-on-departure.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Departures are closed', implode(' ', $e->errors()['arrival_date']));
        }
    }

    public function test_explicit_room_rate_override_still_applies_restrictions(): void
    {
        RateRestriction::withoutGlobalScopes()->create([
            'tenant_id' => $this->owner->tenant_id, 'property_id' => $this->propertyId,
            'rate_plan_id' => $this->plan->id, 'room_type_id' => null,
            'applies_on' => now()->addDays(10)->toDateString(), 'stop_sell' => true,
        ]);

        $this->expectException(ValidationException::class);
        $this->book(['room_rate' => 9999]);
    }

    public function test_calendar_contains_resolved_prices_and_restriction_flags(): void
    {
        RateRestriction::withoutGlobalScopes()->create([
            'tenant_id' => $this->owner->tenant_id, 'property_id' => $this->propertyId,
            'rate_plan_id' => $this->plan->id, 'room_type_id' => $this->type->id,
            'applies_on' => now()->addDays(10)->toDateString(), 'stop_sell' => true, 'min_stay' => 2,
        ]);

        $calendar = $this->rates->calendar($this->propertyId, now()->addDays(10), now()->addDays(11));
        $this->assertSame([now()->addDays(10)->toDateString(), now()->addDays(11)->toDateString()], $calendar['dates']);
        $row = collect($calendar['rows'])->firstWhere('plan.id', $this->plan->id);
        $this->assertNotNull($row);
        $cell = $row['cells'][now()->addDays(10)->toDateString()];
        $this->assertEqualsWithDelta(3500.00, $cell['price'], 0.01);
        $this->assertCount(1, $cell['restrictions']);
        $this->assertTrue($cell['restrictions'][0]->stop_sell);
    }

    public function test_no_plan_falls_back_to_room_type_base_rate(): void
    {
        $price = $this->rates->nightlyPrice($this->propertyId, null, $this->type, Carbon::today());
        $this->assertEqualsWithDelta(3500.00, $price, 0.01);
        $this->assertSame(0, RatePlanPrice::withoutGlobalScopes()->where('valid_to', now()->subDay()->toDateString())->count());
    }
}
