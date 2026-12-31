<?php

namespace App\Modules\Integrations\AiOSELL\Services;

use App\Modules\Integrations\AiOSELL\Models\AiOSELLConnection;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLMapping;
use App\Modules\Properties\Models\HotelProperty;
use App\Modules\Rates\Models\RatePlan;
use App\Modules\Rooms\Models\RoomType;
use Illuminate\Support\Facades\DB;

class AiOSELLConnectionService
{
    public function __construct(private AiOSELLClientFactory $factory) {}

    public function client(): AiOSELLClient
    {
        return AiOSELLClientFactory::make();
    }

    /**
     * Create/update the property's AiOSELL connection. Credentials are
     * write-only from the UI and encrypted at rest — never echoed back.
     */
    public function saveForProperty(HotelProperty $property, array $data, ?array $credentials): AiOSELLConnection
    {
        return DB::transaction(function () use ($property, $data, $credentials) {
            $connection = AiOSELLConnection::withoutGlobalScopes()->firstOrNew([
                'property_id' => $property->id,
            ]);
            $connection->tenant_id = $property->tenant_id;
            $connection->fill([
                'external_property_id' => $data['external_property_id'] ?? $connection->external_property_id,
                'status' => $data['status'] ?? $connection->status ?? 'not_configured',
            ]);
            $settings = array_merge($connection->sync_settings ?? [], [
                'enabled' => (bool) ($data['enabled'] ?? false),
                'auto_sync_inventory' => (bool) ($data['auto_sync_inventory'] ?? false),
                'auto_sync_rates' => (bool) ($data['auto_sync_rates'] ?? false),
            ]);
            // Mock bookings are stored in settings for local dev/tests only.
            if (array_key_exists('mock_bookings', $data)) {
                $settings['mock_bookings'] = $data['mock_bookings'];
            }
            $connection->sync_settings = $settings;

            $incoming = array_filter($credentials ?? [], fn ($v) => filled($v));
            if ($incoming !== []) {
                $merged = array_merge($connection->credentials(), $incoming);
                $connection->setCredentials($merged);
            }
            $connection->save();
            $this->refreshMappingStubs($connection);
            $this->refreshMappingStatus($connection);

            return $connection->fresh();
        });
    }

    public function testConnection(AiOSELLConnection $connection): array
    {
        $result = $this->client()->testConnection($connection);
        $connection->update([
            'status' => $result['success'] ? 'connected' : 'error',
            'last_error' => $result['success'] ? null : $result['message'],
            'last_successful_sync_at' => $result['success'] ? now() : $connection->last_successful_sync_at,
        ]);

        return $result;
    }

    /** Ensure mapping stub rows exist for every room type / rate plan of the property. */
    public function refreshMappingStubs(AiOSELLConnection $connection): void
    {
        foreach (RoomType::withoutGlobalScopes()->where('property_id', $connection->property_id)->get() as $type) {
            AiOSELLMapping::withoutGlobalScopes()->firstOrCreate([
                'tenant_id' => $connection->tenant_id, 'property_id' => $connection->property_id,
                'entity_type' => 'room_type', 'internal_id' => $type->id,
            ], ['status' => 'unmapped']);
        }
        foreach (RatePlan::withoutGlobalScopes()->where('property_id', $connection->property_id)->get() as $plan) {
            AiOSELLMapping::withoutGlobalScopes()->firstOrCreate([
                'tenant_id' => $connection->tenant_id, 'property_id' => $connection->property_id,
                'entity_type' => 'rate_plan', 'internal_id' => $plan->id,
            ], ['status' => 'unmapped']);
        }
    }

    public function refreshMappingStatus(AiOSELLConnection $connection): void
    {
        $mappings = AiOSELLMapping::withoutGlobalScopes()->where('property_id', $connection->property_id)->get();
        $total = $mappings->count();
        $mapped = $mappings->where('status', 'mapped')->count();
        $status = $total === 0 ? 'unmapped' : ($mapped === $total ? 'complete' : ($mapped > 0 ? 'partial' : 'unmapped'));
        $connection->update(['mapping_status' => $status]);
    }

    public function setMapping(AiOSELLConnection $connection, string $entityType, int $internalId, ?string $externalId): AiOSELLMapping
    {
        $mapping = AiOSELLMapping::withoutGlobalScopes()->updateOrCreate([
            'property_id' => $connection->property_id, 'entity_type' => $entityType, 'internal_id' => $internalId,
        ], [
            'tenant_id' => $connection->tenant_id,
            'external_id' => $externalId ?: null,
            'status' => $externalId ? 'mapped' : 'unmapped',
            'last_synced_at' => $externalId ? now() : null,
        ]);
        $this->refreshMappingStatus($connection);

        return $mapping;
    }

    public function internalIdForExternal(AiOSELLConnection $connection, string $entityType, ?string $externalId): ?int
    {
        if (! $externalId) {
            return null;
        }
        $mapping = AiOSELLMapping::withoutGlobalScopes()
            ->where('property_id', $connection->property_id)
            ->where('entity_type', $entityType)
            ->where('external_id', $externalId)
            ->first();

        return $mapping?->internal_id;
    }
}
