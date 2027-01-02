<?php

namespace Tests\Feature\Phase7;

use App\Models\User;
use App\Modules\Core\TenantContext;
use App\Modules\Rates\Models\RatePlan;
use App\Modules\Rates\Models\RatePlanPrice;
use App\Modules\Rates\Models\TaxRule;
use App\Modules\Rooms\Models\RoomType;
use Database\Seeders\Phase1Seeder;
use Database\Seeders\Phase2Seeder;
use Database\Seeders\Phase3Seeder;
use Database\Seeders\Phase7Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RatesUiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private RoomType $type;

    private RatePlan $plan;

    private int $propertyId;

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
        $this->withSession(['current_property_id' => $this->propertyId]);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_rate_plan_crud_via_ui(): void
    {
        $this->get(route('rate-plans.index'))->assertOk()->assertSee('Standard Rate');
        $this->get(route('rate-plans.create'))->assertOk();

        $this->post(route('rate-plans.store'), [
            'name' => 'Corporate Rate', 'code' => 'CORP-DLX', 'room_type_id' => $this->type->id,
            'meal_plan' => 'room_only', 'is_refundable' => '1', 'is_active' => '1',
        ])->assertRedirect(route('rate-plans.index'));

        $this->assertDatabaseHas('rate_plans', ['code' => 'CORP-DLX', 'property_id' => $this->propertyId]);

        $corp = RatePlan::withoutGlobalScopes()->where('code', 'CORP-DLX')->firstOrFail();
        $this->get(route('rate-plans.edit', $corp))->assertOk()->assertSee('Corporate Rate');
        $this->put(route('rate-plans.update', $corp), [
            'name' => 'Corporate Rate', 'code' => 'CORP-DLX', 'room_type_id' => $this->type->id,
            'meal_plan' => 'bed_and_breakfast',
        ])->assertRedirect(route('rate-plans.index'));
        $this->assertDatabaseHas('rate_plans', ['code' => 'CORP-DLX', 'meal_plan' => 'bed_and_breakfast']);

        $this->delete(route('rate-plans.destroy', $corp))->assertRedirect(route('rate-plans.index'));
        $this->assertSoftDeleted('rate_plans', ['code' => 'CORP-DLX']);
    }

    public function test_rate_plan_code_must_be_unique_per_property(): void
    {
        $this->post(route('rate-plans.store'), [
            'name' => 'Duplicate', 'code' => 'STD-DLX', 'meal_plan' => 'room_only',
        ])->assertSessionHasErrors('code');
    }

    public function test_calendar_page_renders_and_price_range_can_be_set(): void
    {
        $this->get(route('rates.calendar', ['from' => now()->addDays(10)->toDateString(), 'to' => now()->addDays(11)->toDateString()]))
            ->assertOk()->assertSee('Rates calendar')->assertSee('Standard Rate');

        $this->post(route('rates.prices.store'), [
            'rate_plan_id' => $this->plan->id, 'room_type_id' => $this->type->id,
            'valid_from' => now()->addDays(10)->toDateString(), 'valid_to' => now()->addDays(11)->toDateString(),
            'amount' => 6000,
        ])->assertRedirect(route('rates.calendar'));

        $this->assertTrue(RatePlanPrice::withoutGlobalScopes()
            ->where('rate_plan_id', $this->plan->id)->where('amount', 6000)
            ->whereDate('valid_from', now()->addDays(10)->toDateString())->exists());

        $this->get(route('rates.calendar', ['from' => now()->addDays(10)->toDateString(), 'to' => now()->addDays(11)->toDateString()]))
            ->assertOk()->assertSee('6,000');
    }

    public function test_price_range_requires_valid_to_on_or_after_from(): void
    {
        $this->post(route('rates.prices.store'), [
            'rate_plan_id' => $this->plan->id, 'room_type_id' => $this->type->id,
            'valid_from' => now()->addDays(11)->toDateString(), 'valid_to' => now()->addDays(10)->toDateString(),
            'amount' => 1000,
        ])->assertSessionHasErrors('valid_to');
    }

    public function test_seasonal_and_restriction_can_be_created_and_deleted(): void
    {
        $this->post(route('rates.seasonal.store'), [
            'rate_plan_id' => $this->plan->id, 'name' => 'UI peak',
            'starts_on' => now()->addDays(10)->toDateString(), 'ends_on' => now()->addDays(12)->toDateString(),
            'adjustment_percent' => 15,
        ])->assertRedirect(route('rates.calendar'));
        $this->assertDatabaseHas('seasonal_rates', ['name' => 'UI peak', 'rate_plan_id' => $this->plan->id]);

        $this->post(route('rates.restrictions.store'), [
            'rate_plan_id' => $this->plan->id, 'room_type_id' => $this->type->id,
            'applies_on' => now()->addDays(10)->toDateString(), 'stop_sell' => '1',
        ])->assertRedirect(route('rates.calendar'));
        $this->assertDatabaseHas('rate_restrictions', ['rate_plan_id' => $this->plan->id, 'stop_sell' => 1]);

        $this->get(route('rates.calendar'))->assertOk()->assertSee('UI peak')->assertSee('STOP-SELL');
    }

    public function test_restriction_requires_at_least_one_constraint(): void
    {
        $this->post(route('rates.restrictions.store'), [
            'applies_on' => now()->addDays(10)->toDateString(),
        ])->assertSessionHasErrors('applies_on');
    }

    public function test_tax_rule_crud_via_ui(): void
    {
        $this->get(route('tax-rules.index'))->assertOk()->assertSee('GST 12%');
        $this->get(route('tax-rules.create'))->assertOk();

        $this->post(route('tax-rules.store'), [
            'name' => 'GST 18% high slab', 'tax_type' => 'gst', 'rate_percent' => 18,
            'sac_code' => '996311', 'applies_to' => 'room', 'amount_from' => 7501,
            'effective_from' => '2026-01-01', 'is_active' => '1',
        ])->assertRedirect(route('tax-rules.index'));
        $this->assertDatabaseHas('tax_rules', ['name' => 'GST 18% high slab', 'property_id' => $this->propertyId]);

        $rule = TaxRule::withoutGlobalScopes()->where('name', 'GST 18% high slab')->firstOrFail();
        $this->put(route('tax-rules.update', $rule), [
            'name' => 'GST 18% high slab', 'tax_type' => 'gst', 'rate_percent' => 18,
            'applies_to' => 'room', 'amount_from' => 7501, 'effective_from' => '2026-01-01',
        ])->assertRedirect(route('tax-rules.index'));

        $this->delete(route('tax-rules.destroy', $rule))->assertRedirect(route('tax-rules.index'));
        $this->assertDatabaseMissing('tax_rules', ['id' => $rule->id]);
    }
}
