<?php

namespace App\Modules\Integrations\AiOSELL\Models;

use App\Modules\Core\Models\BaseModel;
use App\Modules\Properties\Models\HotelProperty;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Crypt;

class AiOSELLConnection extends BaseModel
{
    use SoftDeletes;

    public bool $propertyScoped = true;

    protected $table = 'aiosell_connections';

    protected $fillable = [
        'tenant_id', 'property_id', 'external_property_id', 'status', 'credentials_encrypted',
        'mapping_status', 'sync_settings', 'last_inventory_sync_at', 'last_rate_sync_at',
        'last_successful_sync_at', 'last_error',
    ];

    protected function casts(): array
    {
        return [
            'sync_settings' => 'array',
            'last_inventory_sync_at' => 'datetime',
            'last_rate_sync_at' => 'datetime',
            'last_successful_sync_at' => 'datetime',
        ];
    }

    public function property()
    {
        return $this->belongsTo(HotelProperty::class, 'property_id');
    }

    public function mappings()
    {
        return $this->hasMany(AiOSELLMapping::class, 'property_id', 'property_id');
    }

    public function syncLogs()
    {
        return $this->hasMany(AiOSELLSyncLog::class, 'connection_id');
    }

    /** Credentials are stored encrypted at rest and only ever decrypted server-side. */
    public function setCredentials(array $credentials): void
    {
        $this->credentials_encrypted = Crypt::encryptString(json_encode($credentials));
    }

    public function credentials(): array
    {
        if (blank($this->credentials_encrypted)) {
            return [];
        }
        try {
            return json_decode(Crypt::decryptString($this->credentials_encrypted), true) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    public function isEnabled(): bool
    {
        return ($this->sync_settings['enabled'] ?? false) === true && $this->status !== 'suspended';
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return $this->sync_settings[$key] ?? $default;
    }
}
