<?php

namespace App\Modules\Integrations\AiOSELL\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Integrations\AiOSELL\Jobs\ProcessReservationWebhookJob;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLEventLog;
use App\Modules\Integrations\AiOSELL\Services\AiOSELLConnectionService;
use App\Modules\Integrations\AiOSELL\Services\AiOSELLReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Inbound AiOSELL webhook receiver.
 *
 * UNVERIFIED CONTRACT: the acknowledgement shape, signature header name and
 * HMAC scheme below are assumptions pending the official AiOSELL webhook
 * documentation. The constant parts (store raw → dedupe → queue → fast ACK)
 * follow spec §20 regardless of the final provider contract.
 */
class AiOSELLWebhookController extends Controller
{
    public function __invoke(Request $request, AiOSELLReservationService $reservations, AiOSELLConnectionService $connections): JsonResponse
    {
        $rawBody = $request->getContent();
        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return response()->json(['received' => false, 'error' => 'Invalid JSON payload.'], 422);
        }

        $dto = $connections->client()->parseWebhook($payload);
        $connection = $reservations->findConnectionForExternalProperty($dto->externalPropertyId);

        // Signature check when a webhook secret is configured (assumed HMAC scheme).
        $secret = $connection?->credentials()['webhook_secret'] ?? null;
        $signature = $request->header('X-AiOSELL-Signature');
        if ($secret && ! $connections->client()->verifyWebhookSignature($rawBody, $signature, $secret)) {
            return response()->json(['received' => false, 'error' => 'Invalid webhook signature.'], 401);
        }

        $hash = hash('sha256', $rawBody);

        $event = DB::transaction(function () use ($payload, $dto, $connection, $hash) {
            if ($dto->externalEventId) {
                DB::table('webhook_events')->insertOrIgnore([
                    'source' => 'aiosell', 'provider_event_id' => $dto->externalEventId,
                    'payload_hash' => $hash, 'payload' => json_encode($payload),
                    'status' => 'received', 'received_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);
            } else {
                DB::table('webhook_events')->insert([
                    'source' => 'aiosell', 'provider_event_id' => null,
                    'payload_hash' => $hash, 'payload' => json_encode($payload),
                    'status' => 'received', 'received_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            return AiOSELLEventLog::withoutGlobalScopes()->create([
                'tenant_id' => $connection?->tenant_id, 'property_id' => $connection?->property_id,
                'connection_id' => $connection?->id, 'direction' => 'inbound',
                'event_type' => $dto->eventType, 'external_event_id' => $dto->externalEventId,
                'external_booking_id' => $dto->externalBookingId, 'payload_hash' => $hash,
                'payload' => $payload, 'status' => 'received',
            ]);
        });

        ProcessReservationWebhookJob::dispatch($event->id);

        // Fast acknowledgement; processing continues in the queue.
        return response()->json(['received' => true]);
    }
}
