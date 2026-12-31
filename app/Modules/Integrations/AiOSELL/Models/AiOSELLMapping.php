<?php

namespace App\Modules\Integrations\AiOSELL\Models;

use App\Modules\Core\Models\BaseModel;

class AiOSELLMapping extends BaseModel
{
    public bool $propertyScoped = true;

    protected $table = 'aiosell_mappings';

    protected $fillable = ['tenant_id', 'property_id', 'entity_type', 'internal_id', 'external_id', 'status', 'last_synced_at'];

    protected function casts(): array
    {
        return ['last_synced_at' => 'datetime'];
    }
}
