<?php

namespace App\Modules\Integrations\AiOSELL\Models;

use App\Modules\Core\Models\BaseModel;

class AiOSELLSyncLog extends BaseModel
{
    public bool $propertyScoped = true;

    protected $table = 'aiosell_sync_logs';

    protected $fillable = [
        'tenant_id', 'property_id', 'connection_id', 'sync_type', 'status',
        'records_count', 'details', 'error_message', 'started_at', 'finished_at',
    ];

    protected function casts(): array
    {
        return ['details' => 'array', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
    }
}
