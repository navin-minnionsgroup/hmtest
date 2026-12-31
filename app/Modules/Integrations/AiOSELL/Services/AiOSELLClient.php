<?php

namespace App\Modules\Integrations\AiOSELL\Services;

use App\Modules\Integrations\AiOSELL\DTOs\AiOSELLWebhookDTO;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLConnection;

/**
 * AiOSELL adapter contract (spec §20).
 *
 * This interface is our own abstraction. Method semantics map to the
 * documented AiOSELL capabilities (inventory push, rate push, reservation
 * retrieval, webhook receipt) — the live HTTP implementation must be
 * completed from the official API documentation; see HttpAiOSELLClient.
 */
interface AiOSELLClient
{
    /** @return array{success: bool, message: string} */
    public function testConnection(AiOSELLConnection $connection): array;

    /**
     * @param  array<int, array{external_room_type_id: string, date: string, available: int, stop_sell?: bool}>  $rows
     * @return array{success: bool, message: ?string, records: int}
     */
    public function pushInventory(AiOSELLConnection $connection, array $rows): array;

    /**
     * @param  array<int, array{external_rate_plan_id: string, date: string, amount: float}>  $rows
     * @return array{success: bool, message: ?string, records: int}
     */
    public function pushRates(AiOSELLConnection $connection, array $rows): array;

    /** @return array<int, array> raw reservation payloads (same shape as webhooks) */
    public function fetchReservations(AiOSELLConnection $connection, string $from, string $to): array;

    public function parseWebhook(array $payload): AiOSELLWebhookDTO;

    /** Verify a webhook signature. ASSUMED scheme (HMAC-SHA256 hex over raw body) pending official docs. */
    public function verifyWebhookSignature(string $rawBody, ?string $signature, ?string $secret): bool;
}
