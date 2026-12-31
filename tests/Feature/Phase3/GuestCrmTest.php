<?php

namespace Tests\Feature\Phase3;

use App\Models\User;
use App\Modules\Guests\Models\Guest;
use App\Modules\Reservations\Models\Reservation;
use App\Modules\Rooms\Models\RoomType;
use Database\Seeders\Phase1Seeder;
use Database\Seeders\Phase2Seeder;
use Database\Seeders\Phase3Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestCrmTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(Phase1Seeder::class);
        $this->seed(Phase2Seeder::class);
        $this->seed(Phase3Seeder::class);
        $this->owner = User::where('email', 'owner@sunshine.test')->firstOrFail();
        $this->actingAs($this->owner);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_owner_can_create_guest_and_log_communication(): void
    {
        $this->post(route('guests.store'), [
            'first_name' => 'Kavita', 'last_name' => 'Rao', 'mobile' => '9700000001',
            'email' => 'kavita@example.com', 'city' => 'Pune', 'guest_type' => 'corporate',
            'corporate_affiliation' => 'Acme Ltd', 'preferences' => 'High floor, quiet room',
        ])->assertRedirect();

        $guest = Guest::where('mobile', '9700000001')->firstOrFail();
        $this->get(route('guests.show', $guest))->assertOk()->assertSee('Kavita Rao')->assertSee('Acme Ltd');

        $this->post(route('guests.communications.store', $guest), [
            'channel' => 'call', 'direction' => 'inbound', 'message' => 'Asked for airport pickup.',
        ])->assertRedirect();
        $this->assertDatabaseHas('guest_communication_histories', ['guest_id' => $guest->id, 'channel' => 'call']);
    }

    public function test_blacklist_toggle_is_audit_logged(): void
    {
        $this->post(route('guests.store'), [
            'first_name' => 'Trouble', 'mobile' => '9700000002', 'guest_type' => 'individual',
        ])->assertRedirect();
        $guest = Guest::where('mobile', '9700000002')->firstOrFail();

        $this->post(route('guests.blacklist', $guest), ['reason' => 'Property damage incident 2026'])
            ->assertRedirect();
        $this->assertTrue($guest->fresh()->is_blacklisted);
        $this->assertDatabaseHas('audit_logs', ['entity_type' => Guest::class, 'entity_id' => $guest->id, 'action' => 'guest_blacklisted']);

        $this->post(route('guests.blacklist', $guest), [])->assertRedirect();
        $this->assertFalse($guest->fresh()->is_blacklisted);
    }

    public function test_guest_index_filters_repeat_guests(): void
    {
        $type = RoomType::withoutGlobalScopes()->firstOrFail();
        $guest = Guest::create([
            'tenant_id' => $this->owner->tenant_id, 'first_name' => 'Repeat', 'last_name' => 'Guest',
            'mobile' => '9700000003', 'guest_type' => 'individual',
        ]);
        foreach (['TST-1', 'TST-2'] as $i => $number) {
            Reservation::withoutGlobalScopes()->create([
                'tenant_id' => $this->owner->tenant_id, 'property_id' => $type->property_id,
                'reservation_number' => $number, 'guest_id' => $guest->id, 'room_type_id' => $type->id,
                'source' => 'walk_in', 'arrival_date' => '2026-01-0'.($i + 1), 'departure_date' => '2026-01-0'.($i + 2),
                'nights' => 1, 'adults' => 1, 'booking_status' => 'checked_out',
            ]);
        }

        $this->get(route('guests.index', ['repeat' => 1]))->assertOk()->assertSee('Repeat Guest');
    }

    public function test_cross_tenant_guest_is_not_found(): void
    {
        $foreign = Guest::withoutGlobalScopes()->create([
            'tenant_id' => \App\Modules\SaaS\Models\Tenant::create(['code' => 'OTH', 'name' => 'Other', 'status' => 'active'])->id,
            'first_name' => 'Foreign', 'guest_type' => 'individual',
        ]);
        $this->get(route('guests.show', $foreign))->assertNotFound();
    }
}
