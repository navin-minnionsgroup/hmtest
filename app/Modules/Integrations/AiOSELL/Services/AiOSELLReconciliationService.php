<?php

namespace App\Modules\Integrations\AiOSELL\Services;

use App\Modules\Integrations\AiOSELL\Models\AiOSELLConnection;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLEventLog;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLSyncLog;
use App\Modules\Reservations\Models\Reservation;
use Carbon\Carbon;

/**
 * Pull-based reconciliation: creates PMS reservations for channel bookings
 * that are missing locally. Existing local reservations are NEVER
 * overwritten by reconciliation (stale channel data must not clobber
 * newer local data — spec §20).
 */
class AiOSELLReconciliationService
{
    public function __construct(private AiOSELLConnectionService $connections, private AiOSELLReservationService $reservations) {}

    public function reconcile(AiOSELLConnection $connection): AiOSELLSyncLog
    {
        $log = AiOSELLSyncLog::withoutGlobalScopes()->create([
            'tenant_id' => $connection->tenant_id, 'property_id' => $connection->property_id,
            'connection_id' => $connection->id, 'sync_type' => 'reconciliation', 'status' => 'pending', 'started_at' => now(),
        ]);
        $created = $skipped = $conflicts = 0;

        try {
            $from = now()->subDays(7)->toDateString();
            $to = now()->addDays(60)->toDateString();
            $bookings = $this->connections->client()->fetchReservations($connection, $from, $to);
            foreach ($bookings as $payload) {
                $dto = $this->connections->client()->parseWebhook($payload);
                $existing = $dto->externalBookingId ? Reservation::withoutGlobalScopes()
                    ->where('property_id', $connection->property_id)->where('source', 'aiosell')
                    ->where('external_booking_id', $dto->externalBookingId)->first() : null;
                if ($existing) {
                    $skipped++;
                    continue;
                }
                $event = AiOSELLEventLog::withoutGlobalScopes()->create([
                    'tenant_id' => $connection->tenant_id, 'property_id' => $connection->property_id,
                    'connection_id' => $connection->id, 'direction' => 'inbound',
                    'event_type' => $dto->eventType ?? 'booking_created',
                    'external_event_id' => $dto->externalEventId,
                    'external_booking_id' => $dto->externalBookingId,
                    'payload_hash' => hash('sha256', json_encode($payload)),
                    'payload' => $payload, 'status' => 'received',
                ]);
                $processed = $this->reservations->process($event);
                if ($processed->status === 'processed') {
                    $created++;
                } elseif ($processed->status === 'conflict') {
                    $conflicts++;
                } else {
                    $skipped++;
                }
            }
            $log->update([
                'status' => 'success', 'records_count' => $created,
                'details' => ['created' => $created, 'skipped_existing' => $skipped, 'conflicts' => $conflicts],
                'finished_at' => now(),
            ]);
            $connection->update(['last_successful_sync_at' => now()]);
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed', 'error_message' => $e->getMessage(), 'finished_at' => now()]);
            $connection->update(['last_error' => $e->getMessage(), 'status' => 'error']);
        }

        return $log->fresh();
    }
}
