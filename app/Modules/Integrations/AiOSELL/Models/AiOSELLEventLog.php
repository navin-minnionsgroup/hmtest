<?php

namespace App\Modules\Integrations\AiOSELL\Models;

use App\Modules\Core\Models\BaseModel;
use App\Modules\Reservations\Models\Reservation;

class AiOSELLEventLog extends BaseModel
{
    public bool $propertyScoped = false;

    protected $table = 'aiosell_event_logs';

    protected $fillable = [
        'tenant_id', 'property_id', 'connection_id', 'direction', 'event_type',
        'external_event_id', 'external_booking_id', 'payload_hash', 'payload',
        'status', 'error_message', 'reservation_id', 'processed_at',
    ];

    protected function casts(): array
    {
        return ['payload' => 'array', 'processed_at' => 'datetime'];
    }

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }

    public function conflicts()
    {
        return $this->hasMany(AiOSELLConflict::class, 'event_log_id');
    }
}
