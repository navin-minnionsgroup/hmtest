<?php

namespace Tests\Feature\Phase1;

use App\Models\User;
use App\Modules\Properties\Models\HotelProperty;
use App\Modules\Rooms\Models\Room;
use App\Modules\Rooms\Models\RoomType;
use App\Modules\SaaS\Models\Tenant;
use Database\Seeders\Phase1Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Room $foreignRoom;

    private HotelProperty $foreignProperty;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(Phase1Seeder::class);
        $this->owner = User::where('email', 'owner@sunshine.test')->firstOrFail();

        $tenantB = Tenant::create(['code' => 'ROYAL', 'name' => 'Royal Hotels', 'status' => 'active']);
        $this->foreignProperty = HotelProperty::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id, 'code' => 'ROY1', 'name' => 'Hotel Royal', 'status' => 'active',
        ]);
        $typeB = RoomType::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id, 'property_id' => $this->foreignProperty->id,
            'name' => 'Standard', 'code' => 'STD', 'base_rate' => 2000,
        ]);
        $this->foreignRoom = Room::withoutGlobalScopes()->create([
            'tenant_id' => $tenantB->id, 'property_id' => $this->foreignProperty->id,
            'room_type_id' => $typeB->id, 'room_number' => '999',
            'occupancy_status' => 'available', 'housekeeping_status' => 'ready', 'maintenance_status' => 'ok', 'is_active' => true,
        ]);
    }

    public function test_owner_only_sees_own_tenant_rooms(): void
    {
        $this->actingAs($this->owner)
            ->get(route('rooms.index'))
            ->assertOk()
            ->assertSee('101')
            ->assertDontSee('999');
    }

    public function test_cross_tenant_room_edit_is_not_found(): void
    {
        $this->actingAs($this->owner)
            ->get(route('rooms.edit', $this->foreignRoom))
            ->assertNotFound();
    }

    public function test_cross_tenant_property_switch_is_forbidden(): void
    {
        // Tenant-scoped route binding hides the foreign property (404);
        // the controller additionally abort(403)s if binding ever resolves it.
        $this->actingAs($this->owner)
            ->post(route('properties.switch', $this->foreignProperty))
            ->assertNotFound();
    }

    public function test_model_scope_hides_foreign_tenant_records(): void
    {
        $this->actingAs($this->owner);
        $this->assertTrue(Room::query()->where('room_number', '999')->doesntExist());
        $this->assertTrue(Room::query()->where('room_number', '101')->exists());
    }
}
