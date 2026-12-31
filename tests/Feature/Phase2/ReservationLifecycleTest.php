<?php

namespace Tests\Feature\Phase2;

use App\Models\User;
use App\Modules\Core\TenantContext;
use App\Modules\Reservations\Models\Reservation;
use App\Modules\Reservations\Services\ReservationService;
use App\Modules\Rooms\Models\Room;
use App\Modules\Rooms\Models\RoomType;
use Database\Seeders\Phase1Seeder;
use Database\Seeders\Phase2Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private RoomType $type;

    private int $propertyId;

    private ReservationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(Phase1Seeder::class);
        $this->seed(Phase2Seeder::class);
        $this->owner = User::where('email', 'owner@sunshine.test')->firstOrFail();
        $this->actingAs($this->owner);
        $this->type = RoomType::withoutGlobalScopes()->where('code', 'DLX')->firstOrFail();
        $this->propertyId = $this->type->property_id;
        TenantContext::set($this->owner->tenant_id, $this->propertyId);
        $this->service = app(ReservationService::class);
    }

    private function book(array $overrides = []): Reservation
    {
        return $this->service->create(array_merge([
            'first_name' => 'Rahul', 'last_name' => 'Verma', 'mobile' => '9811111111',
            'room_type_id' => $this->type->id,
            'arrival_date' => now()->toDateString(), 'departure_date' => now()->addDays(2)->toDateString(),
            'adults' => 2, 'children' => 0, 'rooms_count' => 1,
            'source' => 'walk_in', 'booking_status' => 'confirmed',
        ], $overrides), $this->owner->tenant_id, $this->propertyId, $this->owner->id);
    }

    public function test_modify_extends_stay_and_reprices_folio(): void
    {
        $reservation = $this->book();
        $modified = $this->service->modify($reservation, [
            'room_type_id' => $this->type->id,
            'arrival_date' => now()->toDateString(),
            'departure_date' => now()->addDays(4)->toDateString(),
            'adults' => 2, 'children' => 0, 'rooms_count' => 1,
        ]);

        $this->assertSame(4, $modified->nights);
        $this->assertEqualsWithDelta(14000.00, (float) $modified->total_amount, 0.01);
        $this->assertEqualsWithDelta(14000.00, (float) $modified->folio->fresh()->balance_amount, 0.01);
    }

    public function test_checkin_assigns_room_and_checkout_settles_and_dirties_room(): void
    {
        $reservation = $this->book();
        $checkedIn = $this->service->checkIn($reservation);
        $this->assertSame('checked_in', $checkedIn->booking_status);
        $room = $checkedIn->reservationRooms->first()->room;
        $this->assertNotNull($room);
        $this->assertSame('occupied', $room->fresh()->occupancy_status);

        // Balance must be settled first.
        try {
            $this->service->checkOut($checkedIn->fresh());
            $this->fail('Expected validation exception for unpaid balance.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('balance', $e->errors());
        }

        $checkedOut = $this->service->checkOut($checkedIn->fresh(), ['amount' => 7000, 'method' => 'cash'], $this->owner->id);
        $this->assertSame('checked_out', $checkedOut->booking_status);
        $this->assertSame('paid', $checkedOut->payment_status);
        $this->assertSame('available', $room->fresh()->occupancy_status);
        $this->assertSame('dirty', $room->fresh()->housekeeping_status);
    }

    public function test_http_flow_create_view_calendar_and_frontdesk(): void
    {
        $type = $this->type;
        $this->get(route('reservations.index'))->assertOk();

        $this->post(route('reservations.store'), [
            'first_name' => 'Meera', 'mobile' => '9822222222',
            'room_type_id' => $type->id,
            'arrival_date' => now()->toDateString(), 'departure_date' => now()->addDay()->toDateString(),
            'adults' => 2, 'children' => 0, 'rooms_count' => 1, 'source' => 'phone', 'booking_status' => 'confirmed',
        ])->assertRedirect();

        $reservation = Reservation::withoutGlobalScopes()->latest('id')->firstOrFail();
        $this->get(route('reservations.show', $reservation))->assertOk()->assertSee($reservation->reservation_number);
        $this->get(route('calendar.index'))->assertOk()->assertSee($reservation->reservation_number);
        $this->get(route('frontdesk.index'))->assertOk()->assertSee('Meera');

        // Duplicate external booking id for same source/property is rejected at validation.
        $this->post(route('reservations.store'), [
            'first_name' => 'Dup', 'mobile' => '9833333333', 'room_type_id' => $type->id,
            'arrival_date' => now()->addDays(5)->toDateString(), 'departure_date' => now()->addDays(6)->toDateString(),
            'adults' => 1, 'children' => 0, 'rooms_count' => 1, 'source' => 'booking_com',
            'external_booking_id' => 'BK-123', 'booking_status' => 'confirmed',
        ])->assertRedirect();
        $this->post(route('reservations.store'), [
            'first_name' => 'Dup2', 'mobile' => '9844444444', 'room_type_id' => $type->id,
            'arrival_date' => now()->addDays(7)->toDateString(), 'departure_date' => now()->addDays(8)->toDateString(),
            'adults' => 1, 'children' => 0, 'rooms_count' => 1, 'source' => 'booking_com',
            'external_booking_id' => 'BK-123', 'booking_status' => 'confirmed',
        ])->assertSessionHasErrors('external_booking_id');
    }

    public function test_calendar_move_endpoint_reschedules_with_validation(): void
    {
        $reservation = $this->book(['arrival_date' => '2026-04-01', 'departure_date' => '2026-04-03']);

        $this->actingAs($this->owner)->withSession(['current_property_id' => $this->propertyId]);
        $this->postJson(route('reservations.move', $reservation), ['arrival_date' => '2026-04-05'])
            ->assertOk()->assertJson(['status' => 'moved']);

        $this->assertSame('2026-04-05', $reservation->fresh()->arrival_date->toDateString());
        $this->assertSame('2026-04-07', $reservation->fresh()->departure_date->toDateString());
    }

    public function test_cross_tenant_reservation_is_not_found(): void
    {
        $reservation = $this->book();
        $other = User::create([
            'tenant_id' => null, 'name' => 'Other', 'email' => 'other@x.test', 'password' => 'password', 'status' => 'active',
        ]);
        // SaaS admin sees everything by design; use a foreign tenant user instead.
        $hotelB = \App\Modules\SaaS\Models\Tenant::create(['code' => 'BETA', 'name' => 'Beta Hotels', 'status' => 'active']);
        $foreignUser = User::create([
            'tenant_id' => $hotelB->id, 'name' => 'Beta Owner', 'email' => 'b@beta.test', 'password' => 'password', 'status' => 'active',
        ]);
        $role = \App\Modules\Roles\Models\Role::withoutGlobalScopes()->where('slug', 'hotel_owner')->firstOrFail();
        $foreignUser->roles()->attach($role->id, ['tenant_id' => $hotelB->id]);

        $this->actingAs($foreignUser)
            ->get(route('reservations.show', $reservation))
            ->assertNotFound();
    }

    public function test_availability_endpoint_returns_count(): void
    {
        $this->book();
        TenantContext::clear();
        $this->actingAs($this->owner)->withSession(['current_property_id' => $this->propertyId]);
        $this->getJson(route('reservations.availability', [
            'room_type_id' => $this->type->id,
            'arrival_date' => now()->toDateString(),
            'departure_date' => now()->addDay()->toDateString(),
        ]))->assertOk()->assertJson(['available' => 4]);
    }
}
