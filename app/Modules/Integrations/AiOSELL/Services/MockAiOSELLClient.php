<?php

namespace App\Modules\Integrations\AiOSELL\Services;

use App\Modules\Integrations\AiOSELL\DTOs\AiOSELLWebhookDTO;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLConnection;

/**
 * Deterministic mock adapter for local development and automated tests.
 * Makes NO network calls. Behaviour is driven by the connection settings:
 *  - requires external_property_id to be set (otherwise "auth error")
 *  - sync_settings.mock_bookings: reservation payloads for reconciliation
 */
class MockAiOSELLClient implements AiOSELLClient
{
    public function testConnection(AiOSELLConnection $connection): array
    {
        if (blank($connection->external_property_id)) {
            return ['success' => false, 'message' => 'Mock AiOSELL: external property ID is not configured.'];
        }

        return ['success' => true, 'message' => 'Mock AiOSELL connection OK for property '.$connection->external_property_id];
    }

    public function pushInventory(AiOSELLConnection $connection, array $rows): array
    {
        if (blank($connection->external_property_id)) {
            return ['success' => false, 'message' => 'Mock AiOSELL: external property ID is not configured (auth/mapping error).', 'records' => 0];
        }

        return ['success' => true, 'message' => null, 'records' => count($rows)];
    }

    public function pushRates(AiOSELLConnection $connection, array $rows): array
    {
        if (blank($connection->external_property_id)) {
            return ['success' => false, 'message' => 'Mock AiOSELL: external property ID is not configured (auth/mapping error).', 'records' => 0];
        }

        return ['success' => true, 'message' => null, 'records' => count($rows)];
    }

    public function fetchReservations(AiOSELLConnection $connection, string $from, string $to): array
    {
        return $connection->sync_settings['mock_bookings'] ?? [];
    }

    public function parseWebhook(array $payload): AiOSELLWebhookDTO
    {
        return AiOSELLWebhookDTO::fromArray($payload);
    }

    public function verifyWebhookSignature(string $rawBody, ?string $signature, ?string $secret): bool
    {
        if (! $secret) {
            return true; // No secret configured (dev/mock): nothing to verify against.
        }
        if (! $signature) {
            return false;
        }
        $expected = hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, strtolower(trim($signature)));
    }
}
