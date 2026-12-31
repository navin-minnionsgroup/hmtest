<?php

namespace Tests\Feature\Phase3;

use App\Models\User;
use App\Modules\Core\TenantContext;
use App\Modules\Inventory\Services\AvailabilityService;
use App\Modules\Maintenance\Models\MaintenanceTicket;
use App\Modules\Roles\Models\Role;
use App\Modules\Roles\Models\UserPropertyAccess;
use App\Modules\Rooms\Models\Room;
use App\Modules\Rooms\Models\RoomType;
use Database\Seeders\Phase1Seeder;
use Database\Seeders\Phase2Seeder;
use Database\Seeders\Phase3Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private RoomType $type;

    private int $propertyId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(Phase1Seeder::class);
        $this->seed(Phase2Seeder::class);
        $this->seed(Phase3Seeder::class);
        $this->owner = User::where('email', 'owner@sunshine.test')->firstOrFail();
        $this->type = RoomType::withoutGlobalScopes()->where('code', 'DLX')->firstOrFail();
        $this->propertyId = $this->type->property_id;
        $this->actingAs($this->owner);
        $this->get(route('dashboard'))->assertOk();
        TenantContext::set($this->owner->tenant_id, $this->propertyId);
    }

    public function test_out_of_order_room_is_removed_from_availability_and_restored_on_completion(): void
    {
        $room = Room::where('room_number', '102')->firstOrFail();
        $availability = app(AvailabilityService::class);
        $from = now()->addDays(5)->toDateString();
        $to = now()->addDays(7)->toDateString();
        $this->assertSame(5, $availability->getAvailableCount($this->propertyId, $this->type->id, $from, $to));

        $this->post(route('maintenance.store'), [
            'room_id' => $room->id, 'title' => 'AC compressor failure', 'description' => 'Room too hot.',
            'priority' => 'critical', 'room_out_of_order' => '1',
        ])->assertRedirect();

        $ticket = MaintenanceTicket::latest('id')->firstOrFail();
        $this->assertSame('out_of_order', $room->fresh()->occupancy_status);
        $this->assertSame(4, $availability->getAvailableCount($this->propertyId, $this->type->id, $from, $to));

        $this->post(route('maintenance.complete', $ticket), [
            'parts_cost' => 4500, 'labour_cost' => 1500, 'restore_room' => '1',
        ])->assertRedirect();

        $this->assertSame('completed', $ticket->fresh()->status);
        $this->assertSame('available', $room->fresh()->occupancy_status);
        $this->assertSame('ok', $room->fresh()->maintenance_status);
        $this->assertSame(5, $availability->getAvailableCount($this->propertyId, $this->type->id, $from, $to));
    }

    public function test_ticket_lifecycle_assign_and_history(): void
    {
        $techRole = Role::withoutGlobalScopes()->where('slug', 'maintenance_staff')->firstOrFail();
        $tech = User::create([
            'tenant_id' => $this->owner->tenant_id, 'name' => 'Tech One', 'email' => 'tech@sunshine.test',
            'password' => 'password', 'status' => 'active',
        ]);
        $tech->roles()->attach($techRole->id, ['tenant_id' => $this->owner->tenant_id]);
        UserPropertyAccess::create([
            'user_id' => $tech->id, 'tenant_id' => $this->owner->tenant_id,
            'property_id' => $this->propertyId, 'role_id' => $techRole->id,
        ]);

        $this->post(route('maintenance.store'), [
            'title' => 'Leaky tap', 'description' => 'Bathroom tap dripping.', 'priority' => 'low',
        ])->assertRedirect();
        $ticket = MaintenanceTicket::latest('id')->firstOrFail();

        $this->post(route('maintenance.assign', $ticket), ['assigned_to' => $tech->id])->assertRedirect();
        $this->assertSame('in_progress', $ticket->fresh()->status);
        $this->assertDatabaseHas('maintenance_logs', ['maintenance_ticket_id' => $ticket->id, 'action' => 'assigned']);

        $this->actingAs($tech)->withSession(['current_property_id' => $this->propertyId]);
        $this->post(route('maintenance.complete', $ticket), ['parts_cost' => 300, 'labour_cost' => 0])->assertRedirect();
        $this->assertSame('completed', $ticket->fresh()->status);
    }

    public function test_cross_tenant_ticket_is_not_found(): void
    {
        $foreign = MaintenanceTicket::withoutGlobalScopes()->create([
            'tenant_id' => \App\Modules\SaaS\Models\Tenant::create(['code' => 'GAM', 'name' => 'Gamma', 'status' => 'active'])->id,
            'property_id' => $this->propertyId, 'title' => 'Foreign', 'description' => 'x', 'priority' => 'low',
            'status' => 'open', 'reported_at' => now(),
        ]);
        $this->get(route('maintenance.show', $foreign))->assertNotFound();
    }
}
