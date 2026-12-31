<?php

namespace App\Modules\Integrations\AiOSELL\Services;

use App\Modules\Core\TenantContext;
use App\Modules\Integrations\AiOSELL\DTOs\AiOSELLWebhookDTO;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLConnection;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLEventLog;
use App\Modules\Reservations\Models\Reservation;
use App\Modules\Reservations\Services\ReservationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Inbound AiOSELL reservation processing (spec §20):
 * dedupe by provider event id + external booking id, map room/rate,
 * then create/modify/cancel through ReservationService. Failures become
 * conflicts for staff — events are never silently discarded.
 */
class AiOSELLReservationService
{
    public function __construct(
        private AiOSELLConnectionService $connections,
        private AiOSELLConflictService $conflicts,
        private ReservationService $reservations,
    ) {}

    public function findConnectionForExternalProperty(?string $externalPropertyId): ?AiOSELLConnection
    {
        if (! $externalPropertyId) {
            return null;
        }

        return AiOSELLConnection::withoutGlobalScopes()->where('external_property_id', $externalPropertyId)->first();
    }

    public function process(AiOSELLEventLog $event): AiOSELLEventLog
    {
        $event = AiOSELLEventLog::withoutGlobalScopes()->findOrFail($event->id);
        if ($event->status === 'processed') {
            return $event;
        }
        if ($event->tenant_id) {
            TenantContext::set($event->tenant_id, $event->property_id);
        }

        $dto = $this->connections->client()->parseWebhook($event->payload ?? []);
        $event->update([
            'event_type' => $dto->eventType, 'external_event_id' => $dto->externalEventId,
            'external_booking_id' => $dto->externalBookingId, 'status' => 'processing',
        ]);

        // --- Idempotency: same provider event processed before -------------
        if ($dto->externalEventId) {
            $duplicate = AiOSELLEventLog::withoutGlobalScopes()
                ->where('external_event_id', $dto->externalEventId)
                ->where('id', '!=', $event->id)
                ->where('status', 'processed')
                ->exists();
            if ($duplicate) {
                $event->update(['status' => 'duplicate', 'processed_at' => now(), 'error_message' => 'Duplicate provider event ignored.']);

                return $event->fresh();
            }
        }

        try {
            $connection = $event->connection_id
                ? AiOSELLConnection::withoutGlobalScopes()->find($event->connection_id)
                : $this->findConnectionForExternalProperty($dto->externalPropertyId);
            if (! $connection || ! $event->property_id) {
                return $this->conflictAndFail($event, 'unmapped_reservation', 'No AiOSELL property connection matches external property ID "'.($dto->externalPropertyId ?? '').'".', $dto);
            }
            $event->update(['connection_id' => $connection->id, 'tenant_id' => $connection->tenant_id, 'property_id' => $connection->property_id]);

            return match ($dto->eventType) {
                'booking_created' => $this->createBooking($event, $connection, $dto),
                'booking_modified' => $this->modifyBooking($event, $connection, $dto),
                'booking_cancelled' => $this->cancelBooking($event, $connection, $dto),
                default => $this->conflictAndFail($event, 'unknown_event', "Unknown AiOSELL event type \"{$dto->eventType}\".", $dto, $connection),
            };
        } catch (\Throwable $e) {
            $event->update(['status' => 'failed', 'error_message' => $e->getMessage()]);
            if ($event->property_id) {
                $this->conflicts->create($event->tenant_id ?? $connection->tenant_id ?? 0, $event->property_id, 'processing_failure', $e->getMessage(), $event, $event->connection_id, $dto->raw);
            }

            return $event->fresh();
        }
    }

    private function createBooking(AiOSELLEventLog $event, AiOSELLConnection $connection, AiOSELLWebhookDTO $dto): AiOSELLEventLog
    {
        if (! $dto->externalBookingId || ! $dto->arrivalDate || ! $dto->departureDate) {
            return $this->conflictAndFail($event, 'invalid_date', 'Booking event is missing booking ID or stay dates.', $dto, $connection);
        }
        if (Carbon::parse($dto->departureDate)->lte($dto->arrivalDate)) {
            return $this->conflictAndFail($event, 'invalid_date', "Departure {$dto->departureDate} is not after arrival {$dto->arrivalDate}.", $dto, $connection);
        }

        // Duplicate booking-id delivery (different event id): no second reservation.
        $existing = $this->findReservation($connection, $dto->externalBookingId);
        if ($existing) {
            $event->update(['status' => 'duplicate', 'reservation_id' => $existing->id, 'processed_at' => now(), 'error_message' => 'Reservation already exists for this external booking ID.']);

            return $event->fresh();
        }

        $roomTypeId = $this->connections->internalIdForExternal($connection, 'room_type', $dto->externalRoomTypeId);
        if (! $roomTypeId) {
            return $this->conflictAndFail($event, 'missing_room_mapping', "No room-type mapping for AiOSELL room type \"{$dto->externalRoomTypeId}\". Map it in Channel Manager → Mappings, then retry.", $dto, $connection);
        }

        $ratePlanId = $this->connections->internalIdForExternal($connection, 'rate_plan', $dto->externalRatePlanId);
        if ($dto->externalRatePlanId && ! $ratePlanId) {
            // Rate mapping missing is a conflict to resolve, but the booking itself is not discarded.
            $this->conflicts->create($connection->tenant_id, $connection->property_id, 'missing_rate_mapping', "No rate-plan mapping for AiOSELL rate plan \"{$dto->externalRatePlanId}\"; booking created without a rate plan.", $event, $connection->id, $dto->raw);
        }

        $nights = Carbon::parse($dto->arrivalDate)->diffInDays($dto->departureDate);
        $data = array_merge($dto->guest, [
            'room_type_id' => $roomTypeId,
            'rate_plan_id' => $ratePlanId,
            'arrival_date' => $dto->arrivalDate, 'departure_date' => $dto->departureDate,
            'adults' => $dto->adults, 'children' => $dto->children, 'rooms_count' => $dto->roomsCount,
            'source' => 'aiosell', 'external_booking_id' => $dto->externalBookingId,
            'booking_status' => 'confirmed',
        ]);
        if ($dto->totalAmount !== null && $nights > 0) {
            $data['room_rate'] = round($dto->totalAmount / $nights / max(1, $dto->roomsCount), 2);
        }

        $reservation = $this->reservations->create($data, $connection->tenant_id, $connection->property_id, null);
        $event->update(['status' => 'processed', 'reservation_id' => $reservation->id, 'processed_at' => now(), 'error_message' => null]);

        return $event->fresh();
    }

    private function modifyBooking(AiOSELLEventLog $event, AiOSELLConnection $connection, AiOSELLWebhookDTO $dto): AiOSELLEventLog
    {
        $reservation = $this->findReservation($connection, $dto->externalBookingId ?? '');
        if (! $reservation) {
            return $this->conflictAndFail($event, 'unmapped_reservation', "Modification received for unknown AiOSELL booking \"{$dto->externalBookingId}\".", $dto, $connection);
        }
        $data = [
            'room_type_id' => $reservation->room_type_id,
            'arrival_date' => $dto->arrivalDate ?? $reservation->arrival_date->toDateString(),
            'departure_date' => $dto->departureDate ?? $reservation->departure_date->toDateString(),
            'adults' => $dto->adults ?: $reservation->adults,
            'children' => $dto->children,
            'rooms_count' => $dto->roomsCount ?: $reservation->rooms_count,
        ];
        $roomTypeId = $this->connections->internalIdForExternal($connection, 'room_type', $dto->externalRoomTypeId);
        if ($roomTypeId) {
            $data['room_type_id'] = $roomTypeId;
        }
        $this->reservations->modify($reservation, $data);
        $event->update(['status' => 'processed', 'reservation_id' => $reservation->id, 'processed_at' => now()]);

        return $event->fresh();
    }

    private function cancelBooking(AiOSELLEventLog $event, AiOSELLConnection $connection, AiOSELLWebhookDTO $dto): AiOSELLEventLog
    {
        $reservation = $this->findReservation($connection, $dto->externalBookingId ?? '');
        if (! $reservation) {
            return $this->conflictAndFail($event, 'unmapped_reservation', "Cancellation received for unknown AiOSELL booking \"{$dto->externalBookingId}\".", $dto, $connection);
        }
        $this->reservations->cancel($reservation, 'Cancelled via AiOSELL channel manager.');
        $event->update(['status' => 'processed', 'reservation_id' => $reservation->id, 'processed_at' => now()]);

        return $event->fresh();
    }

    private function findReservation(AiOSELLConnection $connection, string $externalBookingId): ?Reservation
    {
        if (! $externalBookingId) {
            return null;
        }

        return Reservation::withoutGlobalScopes()
            ->where('property_id', $connection->property_id)
            ->where('source', 'aiosell')
            ->where('external_booking_id', $externalBookingId)
            ->first();
    }

    private function conflictAndFail(AiOSELLEventLog $event, string $type, string $description, AiOSELLWebhookDTO $dto, ?AiOSELLConnection $connection = null): AiOSELLEventLog
    {
        $tenantId = $event->tenant_id ?? $connection?->tenant_id;
        $propertyId = $event->property_id ?? $connection?->property_id;
        if ($tenantId && $propertyId) {
            $this->conflicts->create($tenantId, $propertyId, $type, $description, $event, $connection?->id, $dto->raw);
        }
        $event->update(['status' => 'conflict', 'error_message' => $description, 'processed_at' => now()]);

        return $event->fresh();
    }
}
