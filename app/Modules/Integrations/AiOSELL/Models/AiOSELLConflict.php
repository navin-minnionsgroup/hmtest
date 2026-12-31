<?php

namespace App\Modules\Integrations\AiOSELL\Models;

use App\Modules\Core\Models\BaseModel;

class AiOSELLConflict extends BaseModel
{
    public bool $propertyScoped = true;

    protected $table = 'aiosell_conflicts';

    protected $fillable = [
        'tenant_id', 'property_id', 'event_log_id', 'connection_id', 'conflict_type',
        'description', 'details', 'status', 'resolution_note', 'resolved_by', 'resolved_at',
    ];

    protected function casts(): array
    {
        return ['details' => 'array', 'resolved_at' => 'datetime'];
    }
}
