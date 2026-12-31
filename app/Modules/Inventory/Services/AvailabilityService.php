<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Models\InventoryAdjustment;
use App\Modules\Reservations\Models\Reservation;
use App\Modules\Rooms\Models\Room;
use App\Modules\Rooms\Models\RoomBlock;
use App\Modules\Rooms\Models\RoomType;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Single source of truth for room availability (spec §9).
 *
 * Hotel-night convention: [arrival, departure) — a stay Jan 10 → Jan 12
 * occupies the nights of Jan 10 and Jan 11, NOT Jan 12.
 */
class AvailabilityService
{
    /** Dates (nights) occupied by a stay. */
    public function nights(\DateTimeInterface $arrival, \DateTimeInterface $departure): array
    {
        $dates = [];
        $cursor = Carbon::instance(\DateTime::createFromInterface($arrival))->startOfDay();
        $end = Carbon::instance(\DateTime::createFromInterface($departure))->startOfDay();
        while ($cursor->lt($end)) {
            $dates[] = $cursor->toDateString();
            $cursor->addDay();
        }

        return $dates;
    }

    public function totalSellableRooms(int $propertyId, int $roomTypeId): int
    {
        return Room::withoutGlobalScopes()
            ->where('property_id', $propertyId)
            ->where('room_type_id', $roomTypeId)
            ->where('is_active', true)
            ->whereNotIn('occupancy_status', ['out_of_order', 'out_of_service'])
            ->count();
    }

    /**
     * Available count per night date in [from, to).
     *
     * @return array<string,int>
     */
    public function calculateAvailableInventory(int $propertyId, int $roomTypeId, $from, $to, ?int $excludeReservationId = null): array
    {
        $from = Carbon::parse($from)->startOfDay();
        $to = Carbon::parse($to)->startOfDay();
        $dates = $this->nights($from, $to);
        $total = $this->totalSellableRooms($propertyId, $roomTypeId);

        $result = [];
        foreach ($dates as $date) {
            $reserved = Reservation::withoutGlobalScopes()
                ->where('reservations.property_id', $propertyId)
                ->whereIn('booking_status', Reservation::ACTIVE_STATUSES)
                ->whereDate('arrival_date', '<', $date.' 23:59:59')
                ->whereDate('departure_date', '>', $date)
                ->when($excludeReservationId, fn ($q) => $q->whereKeyNot($excludeReservationId))
                ->join('reservation_rooms', 'reservation_rooms.reservation_id', '=', 'reservations.id')
                ->where('reservation_rooms.room_type_id', $roomTypeId)
                ->count();

            $blocked = RoomBlock::withoutGlobalScopes()
                ->where('property_id', $propertyId)
                ->whereDate('starts_on', '<=', $date)
                ->whereDate('ends_on', '>=', $date)
                ->where(function ($q) use ($roomTypeId) {
                    $q->where('room_type_id', $roomTypeId)->orWhereNull('room_type_id');
                })
                ->count();

            $adjustment = (int) InventoryAdjustment::withoutGlobalScopes()
                ->where('property_id', $propertyId)
                ->where('room_type_id', $roomTypeId)
                ->whereDate('adjustment_date', $date)
                ->sum('quantity_delta');

            $result[$date] = max(0, $total - $reserved - $blocked + $adjustment);
        }

        return $result;
    }

    /** Minimum available across the stay — the bookable count. */
    public function getAvailableCount(int $propertyId, int $roomTypeId, $arrival, $departure, ?int $excludeReservationId = null): int
    {
        $perDate = $this->calculateAvailableInventory($propertyId, $roomTypeId, $arrival, $departure, $excludeReservationId);

        return $perDate === [] ? 0 : min($perDate);
    }

    /** Room types bookable for at least $rooms rooms over the range. */
    public function getAvailableRoomTypes(int $propertyId, $arrival, $departure, int $rooms = 1): Collection
    {
        return RoomType::withoutGlobalScopes()
            ->where('property_id', $propertyId)
            ->where('is_active', true)
            ->get()
            ->filter(fn (RoomType $t) => $this->getAvailableCount($propertyId, $t->id, $arrival, $departure) >= $rooms)
            ->values();
    }

    public function checkRoomAvailability(int $roomId, $arrival, $departure, ?int $excludeReservationId = null): bool
    {
        $room = Room::withoutGlobalScopes()->find($roomId);
        if (! $room || ! $room->is_active || in_array($room->occupancy_status, ['out_of_order', 'out_of_service'], true)) {
            return false;
        }

        $overlap = Reservation::withoutGlobalScopes()
            ->where('reservations.property_id', $room->property_id)
            ->whereIn('booking_status', Reservation::ACTIVE_STATUSES)
            ->whereDate('arrival_date', '<', Carbon::parse($departure)->toDateString())
            ->whereDate('departure_date', '>', Carbon::parse($arrival)->toDateString())
            ->when($excludeReservationId, fn ($q) => $q->whereKeyNot($excludeReservationId))
            ->join('reservation_rooms', 'reservation_rooms.reservation_id', '=', 'reservations.id')
            ->where('reservation_rooms.room_id', $roomId)
            ->exists();

        return ! $overlap;
    }

    public function getAvailableRooms(int $propertyId, int $roomTypeId, $arrival, $departure, ?int $excludeReservationId = null): Collection
    {
        return Room::withoutGlobalScopes()
            ->where('property_id', $propertyId)
            ->where('room_type_id', $roomTypeId)
            ->where('is_active', true)
            ->whereNotIn('occupancy_status', ['out_of_order', 'out_of_service'])
            ->get()
            ->filter(fn (Room $r) => $this->checkRoomAvailability($r->id, $arrival, $departure, $excludeReservationId))
            ->values();
    }

    /** @throws ValidationException */
    public function validateReservation(int $propertyId, int $roomTypeId, $arrival, $departure, int $roomsCount = 1, ?int $excludeReservationId = null): void
    {
        if (Carbon::parse($departure)->lte($arrival)) {
            throw ValidationException::withMessages(['departure_date' => 'Departure date must be after arrival date.']);
        }
        $available = $this->getAvailableCount($propertyId, $roomTypeId, $arrival, $departure, $excludeReservationId);
        if ($available < $roomsCount) {
            throw ValidationException::withMessages([
                'rooms_count' => "Only {$available} room(s) of this type are available for the selected dates (requested {$roomsCount}).",
            ]);
        }
    }

    public function blockInventory(int $tenantId, int $propertyId, int $roomTypeId, string $date, int $quantity, ?string $reason = null, ?int $userId = null): InventoryAdjustment
    {
        return InventoryAdjustment::withoutGlobalScopes()->create([
            'tenant_id' => $tenantId, 'property_id' => $propertyId, 'room_type_id' => $roomTypeId,
            'adjustment_date' => $date, 'quantity_delta' => -abs($quantity), 'reason' => $reason, 'created_by' => $userId,
        ]);
    }

    public function releaseInventory(int $tenantId, int $propertyId, int $roomTypeId, string $date, int $quantity, ?string $reason = null, ?int $userId = null): InventoryAdjustment
    {
        return InventoryAdjustment::withoutGlobalScopes()->create([
            'tenant_id' => $tenantId, 'property_id' => $propertyId, 'room_type_id' => $roomTypeId,
            'adjustment_date' => $date, 'quantity_delta' => abs($quantity), 'reason' => $reason, 'created_by' => $userId,
        ]);
    }
}
