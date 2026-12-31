<?php

namespace Tests\Feature\Phase1;

use App\Models\User;
use App\Modules\Properties\Models\HotelProperty;
use App\Modules\Rooms\Models\Room;
use App\Modules\Rooms\Models\RoomType;
use Database\Seeders\Phase1Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyRoomCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(Phase1Seeder::class);
        $this->owner = User::where('email', 'owner@sunshine.test')->firstOrFail();
    }

    public function test_owner_can_create_room_type_and_room(): void
    {
        $this->actingAs($this->owner);
        // Prime current property in session via a normal page load.
        $this->get(route('rooms.index'))->assertOk();

        $this->post(route('room-types.store'), [
            'name' => 'Suite', 'code' => 'STE', 'base_rate' => 9000, 'max_occupancy' => 4, 'is_active' => 1,
        ])->assertRedirect(route('room-types.index'));

        $type = RoomType::where('code', 'STE')->firstOrFail();
        $this->post(route('rooms.store'), [
            'room_type_id' => $type->id, 'room_number' => '301', 'floor' => '3',
            'occupancy_status' => 'available', 'housekeeping_status' => 'inspected', 'maintenance_status' => 'ok', 'is_active' => 1,
        ])->assertRedirect(route('rooms.index'));

        $this->assertTrue(Room::where('room_number', '301')->exists());
    }

    public function test_duplicate_room_number_rejected(): void
    {
        $this->actingAs($this->owner)->get(route('rooms.index'));
        $type = RoomType::firstOrFail();

        $this->post(route('rooms.store'), [
            'room_type_id' => $type->id, 'room_number' => '101', 'is_active' => 1,
        ])->assertSessionHasErrors('room_number');
    }

    public function test_wizard_creates_property_with_rooms_rates_and_users(): void
    {
        $this->actingAs($this->owner)
            ->post(route('wizard.store'), [
                'code' => 'GRD1', 'name' => 'Hotel Grand', 'city' => 'Udaipur', 'state' => 'Rajasthan',
                'check_in_time' => '13:00', 'check_out_time' => '11:00', 'invoice_prefix' => 'GRD', 'status' => 'active',
                'room_types' => [['name' => 'Executive', 'code' => 'EXC', 'base_rate' => 5500, 'max_occupancy' => 3]],
                'rooms' => [['room_number' => '401', 'room_type_code' => 'EXC', 'floor' => '4']],
                'taxes' => [['name' => 'GST', 'rate_percent' => 12, 'effective_from' => '2026-01-01']],
                'users' => [['name' => 'Front Desk One', 'email' => 'fd@grand.test', 'password' => 'secret123', 'role_slug' => 'receptionist']],
                'settings' => ['aiosell_settings' => ['enabled' => '1']],
            ])
            ->assertRedirect(route('dashboard'));

        $property = HotelProperty::withoutGlobalScopes()->where('code', 'GRD1')->firstOrFail();
        $this->assertTrue(Room::withoutGlobalScopes()->where('property_id', $property->id)->where('room_number', '401')->exists());
        $this->assertTrue(User::where('tenant_id', $this->owner->tenant_id)->where('email', 'fd@grand.test')->exists());
    }

    public function test_room_status_update_writes_history(): void
    {
        $this->actingAs($this->owner)->get(route('rooms.index'));
        $room = Room::where('room_number', '101')->firstOrFail();

        $this->post(route('rooms.status', $room), ['field' => 'housekeeping_status', 'value' => 'ready'])
            ->assertRedirect();

        $this->assertSame('ready', $room->fresh()->housekeeping_status);
        $this->assertDatabaseHas('room_status_histories', ['room_id' => $room->id, 'new_value' => 'ready']);
    }
}
