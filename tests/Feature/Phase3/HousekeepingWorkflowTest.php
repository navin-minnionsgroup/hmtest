<?php

namespace Tests\Feature\Phase3;

use App\Models\User;
use App\Modules\Core\TenantContext;
use App\Modules\Housekeeping\Models\HousekeepingTask;
use App\Modules\Reservations\Services\ReservationService;
use App\Modules\Roles\Models\Role;
use App\Modules\Roles\Models\UserPropertyAccess;
use App\Modules\Rooms\Models\RoomType;
use Database\Seeders\Phase1Seeder;
use Database\Seeders\Phase2Seeder;
use Database\Seeders\Phase3Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HousekeepingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $supervisor;

    private User $staff;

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
        $this->supervisor = $this->makeUser('housekeeping_supervisor', 'hk-sup@sunshine.test');
        $this->staff = $this->makeUser('housekeeping_staff', 'hk-staff@sunshine.test');
        TenantContext::set($this->owner->tenant_id, $this->propertyId);
    }

    private function makeUser(string $roleSlug, string $email): User
    {
        $role = Role::withoutGlobalScopes()->where('slug', $roleSlug)->firstOrFail();
        $user = User::create([
            'tenant_id' => $this->owner->tenant_id, 'name' => ucfirst(str_replace('_', ' ', $roleSlug)),
            'email' => $email, 'password' => 'password', 'status' => 'active',
        ]);
        $user->roles()->attach($role->id, ['tenant_id' => $this->owner->tenant_id]);
        UserPropertyAccess::create([
            'user_id' => $user->id, 'tenant_id' => $this->owner->tenant_id,
            'property_id' => $this->propertyId, 'role_id' => $role->id,
        ]);

        return $user;
    }

    private function checkedOutReservationWithTask(): HousekeepingTask
    {
        $this->actingAs($this->owner);
        $service = app(ReservationService::class);
        $reservation = $service->create([
            'first_name' => 'Stay', 'mobile' => '9711111111', 'room_type_id' => $this->type->id,
            'arrival_date' => now()->toDateString(), 'departure_date' => now()->addDay()->toDateString(),
            'adults' => 2, 'children' => 0, 'rooms_count' => 1, 'source' => 'walk_in', 'booking_status' => 'confirmed',
        ], $this->owner->tenant_id, $this->propertyId, $this->owner->id);
        $service->checkIn($reservation);
        $service->checkOut($reservation->fresh(), ['amount' => 3500, 'method' => 'cash'], $this->owner->id);

        return HousekeepingTask::withoutGlobalScopes()->where('reservation_id', $reservation->id)->firstOrFail();
    }

    public function test_checkout_creates_housekeeping_task_with_checklist(): void
    {
        $task = $this->checkedOutReservationWithTask();
        $this->assertSame('pending', $task->status);
        $this->assertCount(count(HousekeepingTask::DEFAULT_CHECKLIST), $task->checklistItems);
        $this->assertSame('dirty', $task->room->fresh()->housekeeping_status);
    }

    public function test_full_workflow_assign_clean_inspect_ready(): void
    {
        $task = $this->checkedOutReservationWithTask()->load('room');

        // Staff cannot inspect (supervisor-only action).
        $this->actingAs($this->staff)->withSession(['current_property_id' => $this->propertyId]);
        $this->post(route('housekeeping.start', $task))->assertRedirect();
        $this->assertSame('cleaning', $task->room->fresh()->housekeeping_status);
        $this->post(route('housekeeping.cleaned', $task))->assertRedirect();
        $this->assertSame('clean', $task->room->fresh()->housekeeping_status);
        $this->post(route('housekeeping.inspect', $task))->assertForbidden();

        // Supervisor assigns (already assigned via start path), inspects and approves.
        $this->actingAs($this->supervisor)->withSession(['current_property_id' => $this->propertyId]);
        $this->post(route('housekeeping.inspect', $task))->assertRedirect();
        $this->assertSame('inspected', $task->fresh()->status);
        $this->post(route('housekeeping.ready', $task))->assertRedirect();
        $this->assertSame('ready', $task->fresh()->status);
        $this->assertSame('ready', $task->room->fresh()->housekeeping_status);
        $this->assertDatabaseHas('housekeeping_task_logs', ['housekeeping_task_id' => $task->id, 'action' => 'ready']);
    }

    public function test_inspect_before_cleaned_is_rejected(): void
    {
        $task = $this->checkedOutReservationWithTask();
        $this->actingAs($this->supervisor)->withSession(['current_property_id' => $this->propertyId]);
        $this->post(route('housekeeping.inspect', $task))->assertSessionHasErrors('status');
    }

    public function test_lost_found_and_linen_crud(): void
    {
        $this->actingAs($this->owner)->withSession(['current_property_id' => $this->propertyId]);
        $room = \App\Modules\Rooms\Models\Room::withoutGlobalScopes()->where('room_number', '101')->firstOrFail();

        $this->post(route('housekeeping.lostfound.store'), [
            'item_name' => 'Charger', 'room_id' => $room->id, 'found_location' => 'Drawer', 'found_by' => 'HK Staff',
        ])->assertRedirect();
        $this->assertDatabaseHas('lost_and_found_items', ['item_name' => 'Charger', 'status' => 'stored']);
        $item = \App\Modules\Housekeeping\Models\LostAndFoundItem::firstOrFail();
        $this->put(route('housekeeping.lostfound.update', $item), ['status' => 'returned', 'handed_to' => 'Guest'])->assertRedirect();
        $this->assertSame('returned', $item->fresh()->status);

        $this->post(route('housekeeping.linen.store'), [
            'item_name' => 'Bath towel', 'location' => 'Store', 'quantity_on_hand' => 40, 'par_level' => 50,
        ])->assertRedirect();
        $this->get(route('housekeeping.linen'))->assertOk()->assertSee('Below par');
    }
}
