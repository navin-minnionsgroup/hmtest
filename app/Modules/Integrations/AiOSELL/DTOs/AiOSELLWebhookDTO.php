<?php

namespace App\Modules\Integrations\AiOSELL\DTOs;

/**
 * Normalised inbound AiOSELL reservation event.
 *
 * FIELD NAMES BELOW ARE AN ASSUMED FIXTURE FORMAT for the mock adapter,
 * pending the official AiOSELL webhook documentation. When the docs arrive,
 * only Mock/Http client parsing should change — services consume this DTO.
 */
class AiOSELLWebhookDTO
{
    public function __construct(
        public ?string $eventType = null, // booking_created|booking_modified|booking_cancelled|unknown
        public ?string $externalEventId = null,
        public ?string $externalBookingId = null,
        public ?string $externalPropertyId = null,
        public ?string $externalRoomTypeId = null,
        public ?string $externalRatePlanId = null,
        public ?string $arrivalDate = null,
        public ?string $departureDate = null,
        public int $adults = 1,
        public int $children = 0,
        public int $roomsCount = 1,
        public array $guest = [],
        public ?float $totalAmount = null,
        public array $raw = [],
    ) {}

    public static function fromArray(array $payload): self
    {
        $get = fn (array $keys) => self::firstValue($payload, $keys);
        $eventRaw = strtolower((string) ($get(['event_type', 'type', 'event']) ?? ''));
        $eventType = match (true) {
            str_contains($eventRaw, 'modif') || str_contains($eventRaw, 'update') => 'booking_modified',
            str_contains($eventRaw, 'cancel') => 'booking_cancelled',
            str_contains($eventRaw, 'creat') || str_contains($eventRaw, 'new') || str_contains($eventRaw, 'book') => 'booking_created',
            default => $eventRaw !== '' ? $eventRaw : 'unknown',
        };
        $guest = $payload['guest'] ?? $payload['customer'] ?? [];
        if (! is_array($guest)) {
            $guest = [];
        }

        return new self(
            eventType: $eventType,
            externalEventId: $get(['event_id', 'eventId', 'id']),
            externalBookingId: $get(['booking_id', 'external_booking_id', 'reservation_id', 'bookingId']),
            externalPropertyId: $get(['property_id', 'external_property_id', 'propertyId']),
            externalRoomTypeId: $get(['room_type_id', 'roomTypeId', 'room_id']),
            externalRatePlanId: $get(['rate_plan_id', 'ratePlanId']),
            arrivalDate: $get(['check_in', 'arrival_date', 'checkIn', 'arrival']),
            departureDate: $get(['check_out', 'departure_date', 'checkOut', 'departure']),
            adults: max(1, (int) ($get(['adults']) ?? 1)),
            children: max(0, (int) ($get(['children']) ?? 0)),
            roomsCount: max(1, (int) ($get(['rooms', 'rooms_count', 'room_count']) ?? 1)),
            guest: [
                'first_name' => $guest['first_name'] ?? $guest['name'] ?? 'OTA Guest',
                'last_name' => $guest['last_name'] ?? null,
                'mobile' => $guest['mobile'] ?? $guest['phone'] ?? null,
                'email' => $guest['email'] ?? null,
                'state' => $guest['state'] ?? null,
                'city' => $guest['city'] ?? null,
            ],
            totalAmount: isset($payload['total_amount']) ? (float) $payload['total_amount'] : null,
            raw: $payload,
        );
    }

    private static function firstValue(array $payload, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $payload) && $payload[$key] !== null && $payload[$key] !== '') {
                return (string) $payload[$key];
            }
        }
        // One level of nesting is common in provider payloads (e.g. {"booking": {...}}).
        foreach ($payload as $value) {
            if (is_array($value)) {
                $found = self::firstValue($value, $keys);
                if ($found !== null) {
                    return $found;
                }
            }
        }

        return null;
    }
}
