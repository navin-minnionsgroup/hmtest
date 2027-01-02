<?php

namespace App\Modules\Reservations\Services;

use App\Modules\Billing\Models\Folio;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\FolioService;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Guests\Models\Guest;
use App\Modules\Housekeeping\Services\HousekeepingService;
use App\Modules\Integrations\AiOSELL\Services\AiOSELLInventoryService;
use App\Modules\Inventory\Services\AvailabilityService;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Properties\Models\HotelProperty;
use App\Modules\Rates\Models\TaxRule;
use App\Modules\Rates\Services\RateService;
use App\Modules\Reservations\Models\Reservation;
use App\Modules\Reservations\Models\ReservationGuest;
use App\Modules\Reservations\Models\ReservationRoom;
use App\Modules\Reservations\Models\ReservationStatusHistory;
use App\Modules\Rooms\Models\Room;
use App\Modules\Rooms\Models\RoomType;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationService
{
    public function __construct(private AvailabilityService $availability) {}

    /**
     * Create a reservation. $data keys mirror the form:
     * guest fields (first_name...), room_type_id, rate_plan_id?, room_id?,
     * arrival_date, departure_date, adults, children, rooms_count,
     * discount_amount, advance_payment, payment_method, source,
     * external_booking_id, special_requests, internal_notes, booking_status
     */
    public function create(array $data, int $tenantId, int $propertyId, ?int $userId): Reservation
    {
        return DB::transaction(function () use ($data, $tenantId, $propertyId, $userId) {
            $roomType = RoomType::withoutGlobalScopes()->whereKey($data['room_type_id'])->where('property_id', $propertyId)->lockForUpdate()->firstOrFail();
            $arrival = Carbon::parse($data['arrival_date'])->startOfDay();
            $departure = Carbon::parse($data['departure_date'])->startOfDay();
            $roomsCount = max(1, (int) ($data['rooms_count'] ?? 1));

            $this->availability->validateReservation($propertyId, $roomType->id, $arrival, $departure, $roomsCount);

            $assignedRoom = null;
            if (! empty($data['room_id'])) {
                $assignedRoom = Room::withoutGlobalScopes()->whereKey($data['room_id'])->where('property_id', $propertyId)->first();
                if (! $assignedRoom || $assignedRoom->room_type_id !== $roomType->id
                    || ! $this->availability->checkRoomAvailability($assignedRoom->id, $arrival, $departure)) {
                    throw ValidationException::withMessages(['room_id' => 'The selected room is not available for these dates or does not belong to the selected room type.']);
                }
            }

            $guest = Guest::findOrCreateForReservation($tenantId, $propertyId, $data);
            $pricing = $this->price($roomType, $data, $arrival, $departure, $roomsCount, $propertyId);

            // Lock the property row so folio/reservation numbers stay unique under concurrency.
            $property = HotelProperty::withoutGlobalScopes()->whereKey($propertyId)->lockForUpdate()->firstOrFail();
            $seq = Reservation::withoutGlobalScopes()->where('property_id', $propertyId)->withTrashed()->count() + 1;
            $number = strtoupper($property->invoice_prefix ?: 'RSV').'-'.now()->format('y').'-'.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);

            $reservation = Reservation::withoutGlobalScopes()->create([
                'tenant_id' => $tenantId, 'property_id' => $propertyId,
                'reservation_number' => $number,
                'external_booking_id' => $data['external_booking_id'] ?? null,
                'guest_id' => $guest->id,
                'room_type_id' => $roomType->id,
                'rate_plan_id' => $data['rate_plan_id'] ?? null,
                'source' => $data['source'] ?? 'walk_in',
                'arrival_date' => $arrival->toDateString(), 'departure_date' => $departure->toDateString(),
                'nights' => $pricing['nights'], 'adults' => $data['adults'] ?? 1, 'children' => $data['children'] ?? 0,
                'rooms_count' => $roomsCount,
                'room_rate' => $pricing['room_rate'], 'discount_amount' => $pricing['discount'],
                'tax_amount' => $pricing['tax'], 'total_amount' => $pricing['total'],
                'advance_payment' => 0, 'balance_amount' => $pricing['total'],
                'booking_status' => $data['booking_status'] ?? 'pending',
                'payment_status' => 'unpaid',
                'special_requests' => $data['special_requests'] ?? null,
                'internal_notes' => $data['internal_notes'] ?? null,
                'created_by' => $userId,
            ]);

            $this->buildReservationRooms($reservation, $roomType, $data, $assignedRoom);
            ReservationGuest::withoutGlobalScopes()->create([
                'tenant_id' => $tenantId, 'property_id' => $propertyId,
                'reservation_id' => $reservation->id, 'guest_id' => $guest->id, 'is_primary' => true,
            ]);

            $folio = $this->createFolio($reservation, $guest->id, $userId);
            app(FolioService::class)->addPrecomputedCharge(
                $folio, 'room_charge',
                "Room charges ({$pricing['nights']} night(s) × {$roomsCount} room(s))",
                $pricing['nights'] * $roomsCount, $pricing['room_rate'], $pricing['total'], $pricing['tax'], $userId
            );
            $advance = (float) ($data['advance_payment'] ?? 0);
            if ($advance > 0) {
                $this->recordPayment($reservation, $folio, $advance, $data['payment_method'] ?? 'cash', $data['payment_reference'] ?? null, $userId);
            }
            $this->syncPaymentStatus($reservation);
            $this->history($reservation, null, $reservation->booking_status, 'Reservation created.');
            $this->dispatchChannelSync($propertyId);
            $this->notifyGuest('booking_confirmation', $reservation->fresh());

            return $reservation->fresh(['reservationRooms.room', 'guest', 'folio']);
        });
    }

    public function modify(Reservation $reservation, array $data): Reservation
    {
        return DB::transaction(function () use ($reservation, $data) {
            $reservation = Reservation::withoutGlobalScopes()->whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            if (! $reservation->isActive()) {
                throw ValidationException::withMessages(['booking_status' => 'Only active reservations can be modified.']);
            }
            $roomType = RoomType::withoutGlobalScopes()->whereKey($data['room_type_id'] ?? $reservation->room_type_id)->lockForUpdate()->firstOrFail();
            $arrival = Carbon::parse($data['arrival_date'] ?? $reservation->arrival_date)->startOfDay();
            $departure = Carbon::parse($data['departure_date'] ?? $reservation->departure_date)->startOfDay();
            $roomsCount = max(1, (int) ($data['rooms_count'] ?? $reservation->rooms_count));

            $this->availability->validateReservation($reservation->property_id, $roomType->id, $arrival, $departure, $roomsCount, $reservation->id);

            // Preserve still-valid physical room assignments.
            $previousRoomIds = $reservation->reservationRooms()->pluck('room_id')->filter()->values()->all();

            $pricing = $this->price($roomType, array_merge([
                'adults' => $reservation->adults, 'children' => $reservation->children, 'discount_amount' => $reservation->discount_amount,
            ], $data), $arrival, $departure, $roomsCount, $reservation->property_id);

            $reservation->update([
                'room_type_id' => $roomType->id,
                'rate_plan_id' => $data['rate_plan_id'] ?? $reservation->rate_plan_id,
                'source' => $data['source'] ?? $reservation->source,
                'arrival_date' => $arrival->toDateString(), 'departure_date' => $departure->toDateString(),
                'nights' => $pricing['nights'],
                'adults' => $data['adults'] ?? $reservation->adults,
                'children' => $data['children'] ?? $reservation->children,
                'rooms_count' => $roomsCount,
                'room_rate' => $pricing['room_rate'], 'discount_amount' => $pricing['discount'],
                'tax_amount' => $pricing['tax'], 'total_amount' => $pricing['total'],
                'special_requests' => $data['special_requests'] ?? $reservation->special_requests,
                'internal_notes' => $data['internal_notes'] ?? $reservation->internal_notes,
            ]);

            $reservation->reservationRooms()->delete();
            $keepRooms = collect($previousRoomIds)
                ->filter(fn ($roomId) => $this->availability->checkRoomAvailability((int) $roomId, $arrival, $departure, $reservation->id)
                    && Room::withoutGlobalScopes()->whereKey($roomId)->where('room_type_id', $roomType->id)->exists())
                ->values()->all();
            $this->buildReservationRooms($reservation, $roomType, array_merge([
                'adults' => $reservation->adults, 'children' => $reservation->children,
            ], $data), null, $keepRooms);

            $folio = $reservation->folio;
            if ($folio) {
                $item = $folio->items()->where('item_type', 'room_charge')->first();
                if ($item) {
                    $item->update(['quantity' => $pricing['nights'] * $roomsCount, 'unit_amount' => $pricing['room_rate']]);
                    app(FolioService::class)
                        ->adjustCharge($item->fresh(), $pricing['total'], $pricing['tax']);
                }
            }
            app(FolioService::class)->syncReservationPayment($reservation->fresh());
            $this->history($reservation, $reservation->booking_status, $reservation->booking_status, 'Reservation modified.');
            $this->dispatchChannelSync($reservation->property_id);
            $this->notifyGuest('booking_modification', $reservation->fresh());

            return $reservation->fresh(['reservationRooms.room', 'guest', 'folio']);
        });
    }

    public function cancel(Reservation $reservation, ?string $reason = null): Reservation
    {
        if (in_array($reservation->booking_status, ['checked_out', 'cancelled'], true)) {
            throw ValidationException::withMessages(['booking_status' => 'This reservation cannot be cancelled.']);
        }

        return DB::transaction(function () use ($reservation, $reason) {
            $old = $reservation->booking_status;
            $reservation->update(['booking_status' => 'cancelled', 'balance_amount' => $reservation->balance_amount]);
            if ($reservation->folio) {
                $reservation->folio->update(['status' => 'closed']);
            }
            $this->history($reservation, $old, 'cancelled', $reason ? "Cancelled: {$reason}" : 'Reservation cancelled.');
            $this->dispatchChannelSync($reservation->property_id);
            $this->notifyGuest('booking_cancellation', $reservation->fresh());

            return $reservation->fresh();
        });
    }

    public function transition(Reservation $reservation, string $to, ?string $note = null): Reservation
    {
        $allowed = [
            'pending' => ['confirmed', 'on_hold', 'cancelled', 'no_show'],
            'on_hold' => ['confirmed', 'pending', 'cancelled'],
            'confirmed' => ['on_hold', 'cancelled', 'no_show', 'checked_in'],
        ];
        if (! in_array($to, $allowed[$reservation->booking_status] ?? [], true)) {
            throw ValidationException::withMessages(['booking_status' => "Cannot move a {$reservation->booking_status} reservation to {$to}."]);
        }

        return DB::transaction(function () use ($reservation, $to, $note) {
            $old = $reservation->booking_status;
            $reservation->update(['booking_status' => $to]);
            $this->history($reservation, $old, $to, $note);

            return $reservation->fresh();
        });
    }

    public function checkIn(Reservation $reservation, ?int $roomId = null): Reservation
    {
        return DB::transaction(function () use ($reservation, $roomId) {
            $reservation = Reservation::withoutGlobalScopes()->whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            if (! in_array($reservation->booking_status, ['pending', 'confirmed'], true)) {
                throw ValidationException::withMessages(['booking_status' => 'Only pending/confirmed reservations can be checked in.']);
            }
            foreach ($reservation->reservationRooms as $rr) {
                $room = null;
                if ($roomId && $roomId === $rr->room_id) {
                    $room = Room::withoutGlobalScopes()->findOrFail($roomId);
                } elseif ($rr->room_id) {
                    $room = $rr->room;
                } else {
                    $room = $this->autoAllocateRoom($reservation, $rr);
                    $rr->update(['room_id' => $room->id]);
                }
                if ($room) {
                    $room->update(['occupancy_status' => 'occupied']);
                }
            }
            $old = $reservation->booking_status;
            $reservation->update(['booking_status' => 'checked_in', 'checked_in_at' => now()]);
            $this->history($reservation, $old, 'checked_in', 'Guest checked in.');
            $this->dispatchChannelSync($reservation->property_id);
            $this->notifyGuest('checkin_message', $reservation->fresh());

            return $reservation->fresh(['reservationRooms.room']);
        });
    }

    /**
     * Check out. Any outstanding balance must be settled first ($payment
     * = ['amount'=>.., 'method'=>..]) or already be zero.
     */
    public function checkOut(Reservation $reservation, ?array $payment = null, ?int $userId = null): Reservation
    {
        return DB::transaction(function () use ($reservation, $payment, $userId) {
            $reservation = Reservation::withoutGlobalScopes()->whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            if ($reservation->booking_status !== 'checked_in') {
                throw ValidationException::withMessages(['booking_status' => 'Only checked-in reservations can be checked out.']);
            }
            $folio = $reservation->folio;
            $balance = $folio ? (float) $folio->fresh()->balance_amount : (float) $reservation->balance_amount;
            if ($payment && $balance > 0) {
                $amount = min((float) ($payment['amount'] ?? $balance), $balance);
                $this->recordPayment($reservation, $folio, $amount, $payment['method'] ?? 'cash', $payment['reference'] ?? null, $userId);
                $balance = (float) $folio->fresh()->balance_amount;
            }
            if ($balance > 0.009) {
                throw ValidationException::withMessages(['balance' => 'Outstanding balance of ₹'.number_format($balance, 2).' must be settled before check-out.']);
            }

            foreach ($reservation->reservationRooms as $rr) {
                if ($rr->room) {
                    // Occupancy and housekeeping readiness are separate concepts (§6/§12).
                    $rr->room->update(['occupancy_status' => 'available', 'housekeeping_status' => 'dirty']);
                    // Phase 3: raise a housekeeping cleaning task automatically.
                    if (class_exists(HousekeepingService::class)) {
                        app(HousekeepingService::class)
                            ->createTaskForRoom($rr->room->fresh(), $reservation);
                    }
                }
            }
            $old = $reservation->booking_status;
            $reservation->update(['booking_status' => 'checked_out', 'checked_out_at' => now(), 'balance_amount' => 0, 'payment_status' => 'paid']);
            if ($folio) {
                $folio->update(['status' => 'closed']);
            }
            $this->history($reservation, $old, 'checked_out', 'Guest checked out.');
            $this->dispatchChannelSync($reservation->property_id);
            $this->notifyGuest('checkout_message', $reservation->fresh());
            $this->notifyGuest('feedback_request', $reservation->fresh());

            return $reservation->fresh(['reservationRooms.room', 'folio']);
        });
    }

    public function assignRoom(ReservationRoom $reservationRoom, int $roomId): ReservationRoom
    {
        $reservation = $reservationRoom->reservation;
        abort_unless($reservation && $reservation->isActive(), 422, 'Reservation is not active.');
        $room = Room::withoutGlobalScopes()->whereKey($roomId)->where('property_id', $reservation->property_id)->firstOrFail();
        if ($room->room_type_id !== $reservationRoom->room_type_id) {
            throw ValidationException::withMessages(['room_id' => 'Room does not belong to the booked room type.']);
        }
        if (! $this->availability->checkRoomAvailability($roomId, $reservation->arrival_date, $reservation->departure_date, $reservation->id)) {
            throw ValidationException::withMessages(['room_id' => 'This room is already booked for overlapping dates.']);
        }
        $reservationRoom->update(['room_id' => $roomId]);

        return $reservationRoom->fresh('room');
    }

    public function recordPayment(Reservation $reservation, ?Folio $folio, float $amount, string $method, ?string $reference, ?int $userId): Payment
    {
        $folio ??= $reservation->folio;
        abort_unless($folio, 422, 'Reservation has no folio.');

        return app(PaymentService::class)
            ->record($folio, $amount, $method, $reference, $userId);
    }

    // --- internals -------------------------------------------------------

    private function price(RoomType $roomType, array $data, Carbon $arrival, Carbon $departure, int $roomsCount, int $propertyId): array
    {
        $nights = max(0, (int) $arrival->diffInDays($departure));
        if ($nights < 1) {
            throw ValidationException::withMessages(['departure_date' => 'Departure must be at least one night after arrival.']);
        }
        $ratePlans = app(RateService::class);
        $ratePlanId = ! empty($data['rate_plan_id']) ? (int) $data['rate_plan_id'] : null;
        if (isset($data['room_rate'])) {
            // Explicit front-desk override: flat nightly rate, restrictions still apply.
            $ratePlans->assertBookable($propertyId, $ratePlanId, $roomType->id, $arrival, $departure);
            $rate = (float) $data['room_rate'];
            $roomSubtotal = $rate * $roomsCount * $nights;
        } else {
            // Phase 7: per-night pricing (plan price or base rate, plus seasonal adjustments).
            $priced = $ratePlans->priceStay($propertyId, $ratePlanId, $roomType, $arrival, $departure, $roomsCount);
            $rate = $priced['average_rate'];
            $roomSubtotal = $priced['room_subtotal'];
        }
        $baseCapacity = max(1, (int) $roomType->base_occupancy) * $roomsCount;
        $extraAdults = max(0, (int) ($data['adults'] ?? $roomType->base_occupancy) - $baseCapacity);
        $extraChildren = (int) ($data['children'] ?? 0);
        $extra = ($extraAdults * (float) $roomType->extra_adult_charge + $extraChildren * (float) $roomType->extra_child_charge) * $nights;
        $roomSubtotal += $extra;
        $discount = round((float) ($data['discount_amount'] ?? 0), 2);
        $taxable = max(0, $roomSubtotal - $discount);

        $tax = 0.0;
        $rules = TaxRule::withoutGlobalScopes()
            ->where('property_id', $propertyId)->where('is_active', true)
            ->whereIn('applies_to', ['room', 'all'])
            ->whereDate('effective_from', '<=', $arrival->toDateString())
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $arrival->toDateString()))
            ->get();
        foreach ($rules as $rule) {
            $perNightAmount = $nights > 0 ? $taxable / $nights : $taxable;
            if ($rule->amount_from !== null && $perNightAmount < (float) $rule->amount_from) {
                continue;
            }
            if ($rule->amount_to !== null && $perNightAmount > (float) $rule->amount_to) {
                continue;
            }
            $tax += $taxable * ((float) $rule->rate_percent / 100);
        }

        return [
            'nights' => $nights, 'room_rate' => round($rate, 2), 'discount' => $discount,
            'tax' => round($tax, 2), 'total' => round($taxable + $tax, 2),
        ];
    }

    private function buildReservationRooms(Reservation $reservation, RoomType $roomType, array $data, ?Room $assignedRoom = null, array $keepRoomIds = []): void
    {
        $roomsCount = $reservation->rooms_count;
        $adultsTotal = (int) ($data['adults'] ?? $reservation->adults ?? 1);
        $childrenTotal = (int) ($data['children'] ?? $reservation->children ?? 0);
        $perRoomAdults = intdiv($adultsTotal, $roomsCount);
        $extraAdults = $adultsTotal % $roomsCount;
        $perRoomChildren = intdiv($childrenTotal, $roomsCount);
        $extraChildren = $childrenTotal % $roomsCount;

        for ($i = 0; $i < $roomsCount; $i++) {
            ReservationRoom::withoutGlobalScopes()->create([
                'tenant_id' => $reservation->tenant_id, 'property_id' => $reservation->property_id,
                'reservation_id' => $reservation->id, 'room_type_id' => $roomType->id,
                'room_id' => $assignedRoom && $i === 0 ? $assignedRoom->id : ($keepRoomIds[$i] ?? null),
                'guest_id' => $reservation->guest_id,
                'adults' => $perRoomAdults + ($i < $extraAdults ? 1 : 0),
                'children' => $perRoomChildren + ($i < $extraChildren ? 1 : 0),
            ]);
        }
    }

    private function autoAllocateRoom(Reservation $reservation, ReservationRoom $rr): Room
    {
        $room = $this->availability->getAvailableRooms(
            $reservation->property_id, $rr->room_type_id, $reservation->arrival_date, $reservation->departure_date, $reservation->id
        )->sortBy(fn (Room $r) => $r->housekeeping_status === 'ready' ? 0 : 1)->first();

        if (! $room) {
            throw ValidationException::withMessages(['room_id' => 'No physical room of this type is free for the stay dates.']);
        }

        return $room;
    }

    private function createFolio(Reservation $reservation, ?int $guestId, ?int $userId): Folio
    {
        return Folio::withoutGlobalScopes()->create([
            'tenant_id' => $reservation->tenant_id, 'property_id' => $reservation->property_id,
            'reservation_id' => $reservation->id, 'guest_id' => $guestId,
            'folio_number' => 'FOL-'.$reservation->property_id.'-'.str_pad((string) (Folio::withoutGlobalScopes()->count() + 1), 6, '0', STR_PAD_LEFT),
            'status' => 'open', 'balance_amount' => 0,
        ]);
    }

    private function syncPaymentStatus(Reservation $reservation): void
    {
        $paid = (float) Payment::withoutGlobalScopes()->where('reservation_id', $reservation->id)->where('status', 'success')->sum('amount');
        $total = (float) $reservation->total_amount;
        $status = $paid <= 0 ? 'unpaid' : ($paid >= $total ? 'paid' : 'partial');
        $reservation->update([
            'advance_payment' => $paid,
            'balance_amount' => round($total - $paid, 2),
            'payment_status' => $status,
        ]);
    }

    /** Best-effort guest notification; failures never break the operation. */
    private function notifyGuest(string $template, Reservation $reservation): void
    {
        try {
            app(NotificationService::class)
                ->notifyReservation($template, $reservation);
        } catch (\Throwable) {
            // Notifications are side-effects; the booking itself already succeeded.
        }
    }

    /** Trigger AiOSELL inventory/rate sync after inventory-affecting changes (no-op when not configured). */
    private function dispatchChannelSync(int $propertyId): void
    {
        if (class_exists(AiOSELLInventoryService::class)) {
            app(AiOSELLInventoryService::class)
                ->dispatchInventorySyncForProperty($propertyId);
        }
    }

    private function history(Reservation $reservation, ?string $old, string $new, ?string $note): void
    {
        ReservationStatusHistory::withoutGlobalScopes()->create([
            'tenant_id' => $reservation->tenant_id, 'property_id' => $reservation->property_id,
            'reservation_id' => $reservation->id, 'old_status' => $old, 'new_status' => $new,
            'note' => $note, 'changed_by' => auth()->id(),
        ]);
    }
}
