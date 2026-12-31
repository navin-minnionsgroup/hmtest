<?php

namespace App\Modules\Integrations\AiOSELL\Services;

use App\Modules\Integrations\AiOSELL\Models\AiOSELLConnection;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLMapping;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLSyncLog;
use App\Modules\Inventory\Services\AvailabilityService;
use App\Modules\Rates\Models\RatePlan;
use App\Modules\Rates\Models\RatePlanPrice;
use App\Modules\Rooms\Models\RoomType;
use Carbon\Carbon;

class AiOSELLInventoryService
{
    public function __construct(private AvailabilityService $availability, private AiOSELLConnectionService $connections) {}

    public function syncInventory(AiOSELLConnection $connection): AiOSELLSyncLog
    {
        $log = $this->startLog($connection, 'inventory');
        try {
            $days = (int) ($connection->setting('sync_days', config('aiosell.sync_days', 60)));
            $rows = [];
            $skippedTypes = 0;
            foreach ($this->mappedRoomTypes($connection) as $type) {
                $externalId = $this->externalId($connection, 'room_type', $type->id);
                if (! $externalId) {
                    $skippedTypes++;
                    continue;
                }
                $from = now()->startOfDay();
                $perDate = $this->availability->calculateAvailableInventory(
                    $connection->property_id, $type->id, $from, $from->copy()->addDays($days)
                );
                foreach ($perDate as $date => $available) {
                    $rows[] = ['external_room_type_id' => $externalId, 'date' => $date, 'available' => $available, 'stop_sell' => $available === 0];
                }
            }
            $result = $this->connections->client()->pushInventory($connection, $rows);
            return $this->finishLog($connection, $log, $result, ['skipped_room_types' => $skippedTypes, 'days' => $days], 'last_inventory_sync_at');
        } catch (\Throwable $e) {
            return $this->failLog($connection, $log, $e);
        }
    }

    public function syncRates(AiOSELLConnection $connection): AiOSELLSyncLog
    {
        $log = $this->startLog($connection, 'rates');
        try {
            $days = (int) ($connection->setting('sync_days', config('aiosell.sync_days', 60)));
            $rows = [];
            $plans = RatePlan::withoutGlobalScopes()->where('property_id', $connection->property_id)->where('is_active', true)->get();
            foreach ($plans as $plan) {
                $externalId = $this->externalId($connection, 'rate_plan', $plan->id);
                if (! $externalId) {
                    continue;
                }
                $roomType = $plan->room_type_id ? RoomType::withoutGlobalScopes()->find($plan->room_type_id) : null;
                for ($i = 0; $i < $days; $i++) {
                    $date = now()->startOfDay()->addDays($i);
                    $price = RatePlanPrice::withoutGlobalScopes()
                        ->where('rate_plan_id', $plan->id)->whereDate('valid_from', '<=', $date->toDateString())
                        ->where(fn ($q) => $q->whereNull('valid_to')->orWhereDate('valid_to', '>=', $date->toDateString()))
                        ->latest('valid_from')->first();
                    $amount = $price ? (float) $price->amount : (float) ($roomType?->base_rate ?? 0);
                    $rows[] = ['external_rate_plan_id' => $externalId, 'date' => $date->toDateString(), 'amount' => $amount];
                }
            }
            $result = $this->connections->client()->pushRates($connection, $rows);
            return $this->finishLog($connection, $log, $result, ['days' => $days], 'last_rate_sync_at');
        } catch (\Throwable $e) {
            return $this->failLog($connection, $log, $e);
        }
    }

    /** Dispatch inventory sync if enabled for the property (safe no-op otherwise). */
    public function dispatchInventorySyncForProperty(int $propertyId): void
    {
        try {
            $connection = AiOSELLConnection::withoutGlobalScopes()->where('property_id', $propertyId)->first();
            if ($connection && $connection->isEnabled() && ($connection->sync_settings['auto_sync_inventory'] ?? false)) {
                \App\Modules\Integrations\AiOSELL\Jobs\SyncInventoryJob::dispatch($connection->id)->afterCommit();
            }
            if ($connection && $connection->isEnabled() && ($connection->sync_settings['auto_sync_rates'] ?? false)) {
                \App\Modules\Integrations\AiOSELL\Jobs\SyncRatesJob::dispatch($connection->id)->afterCommit();
            }
        } catch (\Throwable) {
            // Channel sync must never break a front-desk operation.
        }
    }

    private function mappedRoomTypes(AiOSELLConnection $connection)
    {
        return RoomType::withoutGlobalScopes()->where('property_id', $connection->property_id)->where('is_active', true)->get();
    }

    private function externalId(AiOSELLConnection $connection, string $entityType, int $internalId): ?string
    {
        $mapping = AiOSELLMapping::withoutGlobalScopes()
            ->where('property_id', $connection->property_id)
            ->where('entity_type', $entityType)->where('internal_id', $internalId)->first();

        return $mapping?->external_id;
    }

    private function startLog(AiOSELLConnection $connection, string $type): AiOSELLSyncLog
    {
        return AiOSELLSyncLog::withoutGlobalScopes()->create([
            'tenant_id' => $connection->tenant_id, 'property_id' => $connection->property_id,
            'connection_id' => $connection->id, 'sync_type' => $type, 'status' => 'pending',
            'started_at' => now(),
        ]);
    }

    private function finishLog(AiOSELLConnection $connection, AiOSELLSyncLog $log, array $result, array $details, string $timestampField): AiOSELLSyncLog
    {
        $log->update([
            'status' => ($result['success'] ?? false) ? 'success' : 'failed',
            'records_count' => $result['records'] ?? 0,
            'details' => array_merge($details, ['message' => $result['message'] ?? null]),
            'error_message' => ($result['success'] ?? false) ? null : ($result['message'] ?? 'Sync failed.'),
            'finished_at' => now(),
        ]);
        if ($result['success'] ?? false) {
            $connection->update([$timestampField => now(), 'last_successful_sync_at' => now(), 'last_error' => null, 'status' => 'connected']);
        } else {
            $connection->update(['last_error' => $result['message'] ?? 'Sync failed.', 'status' => 'error']);
        }

        return $log->fresh();
    }

    private function failLog(AiOSELLConnection $connection, AiOSELLSyncLog $log, \Throwable $e): AiOSELLSyncLog
    {
        $log->update(['status' => 'failed', 'error_message' => $e->getMessage(), 'finished_at' => now()]);
        $connection->update(['last_error' => $e->getMessage(), 'status' => 'error']);

        return $log->fresh();
    }
}
