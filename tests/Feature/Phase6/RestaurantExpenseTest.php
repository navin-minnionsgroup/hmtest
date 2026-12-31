<?php

namespace Tests\Feature\Phase6;

use App\Models\User;
use App\Modules\Core\TenantContext;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Expenses\Models\ExpenseCategory;
use App\Modules\Restaurants\Models\MenuItem;
use App\Modules\Restaurants\Models\Outlet;
use App\Modules\Restaurants\Services\RestaurantService;
use App\Modules\Reservations\Services\ReservationService;
use App\Modules\Roles\Models\Role;
use App\Modules\Roles\Models\UserPropertyAccess;
use App\Modules\Rooms\Models\RoomType;
use Database\Seeders\Phase1Seeder;
use Database\Seeders\Phase2Seeder;
use Database\Seeders\Phase3Seeder;
use Database\Seeders\Phase6Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestaurantExpenseTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private RoomType $type;

    private int $propertyId;

    private Outlet $outlet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(Phase1Seeder::class);
        $this->seed(Phase2Seeder::class);
        $this->seed(Phase3Seeder::class);
        $this->seed(Phase6Seeder::class);
        $this->owner = User::where('email', 'owner@sunshine.test')->firstOrFail();
        $this->actingAs($this->owner);
        $this->type = RoomType::withoutGlobalScopes()->where('code', 'DLX')->firstOrFail();
        $this->propertyId = $this->type->property_id;
        $this->outlet = Outlet::withoutGlobalScopes()->where('property_id', $this->propertyId)->firstOrFail();
        TenantContext::set($this->owner->tenant_id, $this->propertyId);
        $this->get(route('dashboard'))->assertOk();
    }

    private function bookReservation(array $overrides = [])
    {
        return app(ReservationService::class)->create(array_merge([
            'first_name' => 'Diner', 'mobile' => '9677777777',
            'room_type_id' => $this->type->id,
            'arrival_date' => now()->toDateString(), 'departure_date' => now()->addDays(2)->toDateString(),
            'adults' => 2, 'rooms_count' => 1, 'source' => 'walk_in', 'booking_status' => 'confirmed',
        ], $overrides), $this->owner->tenant_id, $this->propertyId, $this->owner->id);
    }

    private function line(string $name, float $qty = 1): array
    {
        $item = MenuItem::withoutGlobalScopes()->where('name', $name)->firstOrFail();

        return ['menu_item_id' => $item->id, 'quantity' => $qty];
    }

    public function test_dine_in_order_totals_and_status_flow(): void
    {
        $order = app(RestaurantService::class)->createOrder([
            'outlet_id' => $this->outlet->id, 'order_type' => 'dine_in',
            'lines' => [$this->line('Paneer Tikka', 2), $this->line('Masala Chai')],
        ], $this->owner->tenant_id, $this->propertyId, $this->owner->id);

        // 2×350 + 80 = 780 taxable, 5% tax = 39 → 819.
        $this->assertEqualsWithDelta(780.00, (float) $order->subtotal, 0.01);
        $this->assertEqualsWithDelta(39.00, (float) $order->tax_amount, 0.01);
        $this->assertEqualsWithDelta(819.00, (float) $order->total_amount, 0.01);
        $this->assertSame('pending', $order->status);

        $service = app(RestaurantService::class);
        $service->advanceStatus($order, 'preparing');
        $service->advanceStatus($order->fresh(), 'served');
        $settled = $service->settleWithPayment($order->fresh(), 'upi', $this->owner->id);
        $this->assertSame('billed', $settled->status);
        $this->assertSame('paid', $settled->payment_status);
    }

    public function test_room_posting_requires_checked_in_guest(): void
    {
        $reservation = $this->bookReservation();
        $service = app(RestaurantService::class);

        try {
            $service->createOrder([
                'outlet_id' => $this->outlet->id, 'order_type' => 'room_charge',
                'reservation_id' => $reservation->id,
                'lines' => [$this->line('Butter Naan', 2)],
            ], $this->owner->tenant_id, $this->propertyId, $this->owner->id);
            $this->fail('Expected validation for posting to non-checked-in reservation.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('reservation_id', $e->errors());
        }

        app(ReservationService::class)->checkIn($reservation->fresh());
        $balanceBefore = (float) $reservation->folio->fresh()->balance_amount;
        $order = $service->createOrder([
            'outlet_id' => $this->outlet->id, 'order_type' => 'room_charge',
            'reservation_id' => $reservation->id,
            'lines' => [$this->line('Butter Naan', 2)],
        ], $this->owner->tenant_id, $this->propertyId, $this->owner->id);

        $this->assertSame('posted_to_room', $order->payment_status);
        // 2 × ₹60 = 120 + 5% = 126 posted to the folio.
        $this->assertEqualsWithDelta($balanceBefore + 126.00, (float) $reservation->folio->fresh()->balance_amount, 0.01);

        try {
            $service->settleWithPayment($order, 'cash', $this->owner->id);
            $this->fail('Expected room-charge settlement rejection.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('order', $e->errors());
        }
    }

    public function test_post_to_room_requires_permission_via_http(): void
    {
        $cashierRole = Role::withoutGlobalScopes()->where('slug', 'restaurant_cashier')->firstOrFail();
        $cashier = User::create([
            'tenant_id' => $this->owner->tenant_id, 'name' => 'Outlet Cashier', 'email' => 'outlet-cash@sunshine.test',
            'password' => 'password', 'status' => 'active',
        ]);
        $cashier->roles()->attach($cashierRole->id, ['tenant_id' => $this->owner->tenant_id]);
        UserPropertyAccess::create([
            'user_id' => $cashier->id, 'tenant_id' => $this->owner->tenant_id,
            'property_id' => $this->propertyId, 'role_id' => $cashierRole->id,
        ]);
        $item = MenuItem::withoutGlobalScopes()->firstOrFail();

        $this->actingAs($cashier)->withSession(['current_property_id' => $this->propertyId]);
        $this->post(route('restaurant.orders.store'), [
            'outlet_id' => $this->outlet->id, 'order_type' => 'room_charge', 'reservation_id' => 1,
            'lines' => [['menu_item_id' => $item->id, 'quantity' => 1]],
        ])->assertForbidden();
    }

    public function test_expense_create_approve_reject_flow(): void
    {
        $category = ExpenseCategory::withoutGlobalScopes()->where('name', 'Utilities')->firstOrFail();
        $this->post(route('expenses.store'), [
            'expense_category_id' => $category->id, 'vendor_name' => 'Power Co',
            'expense_date' => now()->toDateString(), 'description' => 'Electricity bill April',
            'amount' => 12500, 'tax_amount' => 0, 'payment_method' => 'bank_transfer', 'reference_number' => 'BILL-77',
        ])->assertRedirect();

        $expense = Expense::latest('id')->firstOrFail();
        $this->assertSame('pending', $expense->approval_status);

        $this->post(route('expenses.approve', $expense), ['note' => 'Verified against meter reading'])->assertRedirect();
        $this->assertSame('approved', $expense->fresh()->approval_status);
        $this->assertEqualsWithDelta(12500, (float) $expense->fresh()->total_with_tax, 0.01);

        // Second expense gets rejected.
        Expense::create([
            'tenant_id' => $this->owner->tenant_id, 'property_id' => $this->propertyId,
            'expense_date' => now()->toDateString(), 'description' => 'Duplicate bill', 'amount' => 999,
            'payment_method' => 'cash', 'approval_status' => 'pending', 'created_by' => $this->owner->id,
        ]);
        $second = Expense::latest('id')->firstOrFail();
        $this->post(route('expenses.reject', $second), ['note' => 'Duplicate of BILL-77'])->assertRedirect();
        $this->assertSame('rejected', $second->fresh()->approval_status);
    }

    public function test_cross_tenant_expense_edit_is_not_found(): void
    {
        $foreignTenant = \App\Modules\SaaS\Models\Tenant::create(['code' => 'ZET', 'name' => 'Zeta', 'status' => 'active']);
        $foreign = Expense::withoutGlobalScopes()->create([
            'tenant_id' => $foreignTenant->id, 'property_id' => $this->propertyId,
            'expense_date' => now()->toDateString(), 'description' => 'Foreign expense', 'amount' => 100,
            'payment_method' => 'cash', 'approval_status' => 'pending',
        ]);
        $this->get(route('expenses.edit', $foreign))->assertNotFound();
    }
}
