<?php

namespace Tests\Feature\Phase2;

use App\Models\User;
use App\Modules\Core\TenantContext;
use App\Modules\Inventory\Services\AvailabilityService;
use App\Modules\Rooms\Models\Room;
use App\Modules\Rooms\Models\RoomType;
use Database\Seeders\Phase1Seeder;
use Database\Seeders\Phase2Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Modules\Reservations\Services\ReservationService;

class ReservationAvailabilityTest extends TestCase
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
        $this->owner = User::where('email', 'owner@sunshine.test')->firstOrFail();
        $this->actingAs($this->owner);
        $this->type = RoomType::withoutGlobalScopes()->where('code', 'DLX')->firstOrFail();
        $this->propertyId = $this->type->property_id;
        TenantContext::set($this->owner->tenant_id, $this->propertyId);
    }

    private function book(array $overrides = [])
    {
        /** @var ReservationService $service */
        $service = app(ReservationService::class);

        return $service->create(array_merge([
            'first_name' => 'Asha', 'last_name' => 'Sharma', 'mobile' => '9812345678',
            'room_type_id' => $this->type->id,
            'arrival_date' => '2026-03-10', 'departure_date' => '2026-03-12',
            'adults' => 2, 'children' => 0, 'rooms_count' => 1,
            'source' => 'walk_in', 'booking_status' => 'confirmed',
        ], $overrides), $this->owner->tenant_id, $this->propertyId, $this->owner->id);
    }

    public function test_hotel_night_convention_checkout_day_is_free(): void
    {
        $room = Room::withoutGlobalScopes()->where('room_number', '101')->firstOrFail();
        $this->book(['room_id' => $room->id]); // occupies nights 10th + 11th

        $availability = app(AvailabilityService::class);
        $this->assertTrue($availability->checkRoomAvailability($room->id, '2026-03-12', '2026-03-14'));
        $this->assertFalse($availability->checkRoomAvailability($room->id, '2026-03-11', '2026-03-13'));
        $this->assertTrue($availability->checkRoomAvailability($room->id, '2026-03-09', '2026-03-10'));
    }

    public function test_same_room_double_booking_is_rejected(): void
    {
        $room = Room::withoutGlobalScopes()->where('room_number', '102')->firstOrFail();
        $this->book(['room_id' => $room->id, 'mobile' => '9000000001']);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->book(['room_id' => $room->id, 'mobile' => '9000000002', 'arrival_date' => '2026-03-11', 'departure_date' => '2026-03-13']);
    }

    public function test_type_oversell_is_rejected_when_all_rooms_booked(): void
    {
        // Seeded property has 5 DLX rooms.
        for ($i = 1; $i <= 5; $i++) {
            $this->book(['mobile' => '900000001'.$i]);
        }

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->book(['mobile' => '9000000099']);
    }

    public function test_pricing_advance_and_partial_payment_status(): void
    {
        $reservation = $this->book(['advance_payment' => 2000, 'payment_method' => 'upi']);

        $this->assertSame(2, $reservation->nights);
        $this->assertEqualsWithDelta(7000.00, (float) $reservation->total_amount, 0.01);
        $this->assertEqualsWithDelta(5000.00, (float) $reservation->balance_amount, 0.01);
        $this->assertSame('partial', $reservation->payment_status);
        $this->assertEqualsWithDelta(5000.00, (float) $reservation->folio->fresh()->balance_amount, 0.01);
    }

    public function test_multi_room_booking_creates_one_row_per_room(): void
    {
        $reservation = $this->book(['rooms_count' => 2, 'adults' => 4, 'mobile' => '9000000100']);
        $this->assertCount(2, $reservation->reservationRooms);
        $this->assertEqualsWithDelta(14000.00, (float) $reservation->total_amount, 0.01);
    }

    public function test_cancel_releases_inventory(): void
    {
        $room = Room::withoutGlobalScopes()->where('room_number', '103')->firstOrFail();
        $reservation = $this->book(['room_id' => $room->id, 'mobile' => '9000000101']);
        app(ReservationService::class)->cancel($reservation, 'Guest plans changed');

        $availability = app(AvailabilityService::class);
        $this->assertTrue($availability->checkRoomAvailability($room->id, '2026-03-10', '2026-03-12'));
        // Rebooking now succeeds.
        $this->book(['room_id' => $room->id, 'mobile' => '9000000102']);
        $this->assertTrue(true);
    }
}
