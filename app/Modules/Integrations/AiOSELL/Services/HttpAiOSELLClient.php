<?php

namespace App\Modules\Integrations\AiOSELL\Services;

use App\Modules\Integrations\AiOSELL\DTOs\AiOSELLWebhookDTO;
use App\Modules\Integrations\AiOSELL\Exceptions\AiOSELLNotConfiguredException;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLConnection;

/**
 * Live AiOSELL HTTP adapter — INTENTIONALLY UNVERIFIED / NOT IMPLEMENTED.
 *
 * Per spec §20, no endpoints, payloads, auth headers or webhook signature
 * schemes may be invented. This class exists so the driver flip in
 * AiOSELLClientFactory is explicit. To implement it:
 *  1. Obtain the official AiOSELL API documentation + sandbox credentials.
 *  2. Confirm: base URL, authentication, property/room/rate-plan mapping
 *     endpoints, inventory + rate sync payloads, reservation retrieval,
 *     webhook event shapes and signature scheme, ACK contract, rate limits.
 *  3. Implement each method below against those docs with mocked tests
 *     using recorded fixture payloads (never live calls in CI).
 */
class HttpAiOSELLClient implements AiOSELLClient
{
    private function notImplemented(string $method): never
    {
        throw new AiOSELLNotConfiguredException(
            "AiOSELL live method {$method}() is unverified: official API documentation/credentials have not been supplied yet. "
            'Use the mock driver until the live adapter is built from the docs.'
        );
    }

    public function testConnection(AiOSELLConnection $connection): array
    {
        $this->notImplemented(__FUNCTION__);
    }

    public function pushInventory(AiOSELLConnection $connection, array $rows): array
    {
        $this->notImplemented(__FUNCTION__);
    }

    public function pushRates(AiOSELLConnection $connection, array $rows): array
    {
        $this->notImplemented(__FUNCTION__);
    }

    public function fetchReservations(AiOSELLConnection $connection, string $from, string $to): array
    {
        $this->notImplemented(__FUNCTION__);
    }

    public function parseWebhook(array $payload): AiOSELLWebhookDTO
    {
        // Parsing is transport-independent; the assumed fixture mapping in the
        // DTO must be replaced with the documented shape when docs arrive.
        return AiOSELLWebhookDTO::fromArray($payload);
    }

    public function verifyWebhookSignature(string $rawBody, ?string $signature, ?string $secret): bool
    {
        $this->notImplemented(__FUNCTION__.' (signature scheme unverified)');
    }
}
