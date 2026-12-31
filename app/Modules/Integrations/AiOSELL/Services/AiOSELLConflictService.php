<?php

namespace App\Modules\Integrations\AiOSELL\Services;

use App\Modules\Integrations\AiOSELL\Models\AiOSELLConflict;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLEventLog;

class AiOSELLConflictService
{
    public function create(int $tenantId, int $propertyId, string $type, string $description, ?AiOSELLEventLog $event = null, ?int $connectionId = null, array $details = []): AiOSELLConflict
    {
        return AiOSELLConflict::withoutGlobalScopes()->create([
            'tenant_id' => $tenantId, 'property_id' => $propertyId,
            'event_log_id' => $event?->id, 'connection_id' => $connectionId,
            'conflict_type' => $type, 'description' => $description, 'details' => $details,
            'status' => 'open',
        ]);
    }

    public function resolve(AiOSELLConflict $conflict, string $resolution, int $userId, string $status = 'resolved'): AiOSELLConflict
    {
        $conflict->update([
            'status' => $status, 'resolution_note' => $resolution,
            'resolved_by' => $userId, 'resolved_at' => now(),
        ]);

        return $conflict->fresh();
    }
}
