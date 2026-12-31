<?php

namespace App\Modules\Notifications\Models;

use App\Modules\Core\Models\BaseModel;

class NotificationLog extends BaseModel
{
    protected $fillable = [
        'tenant_id', 'property_id', 'guest_id', 'reservation_id', 'channel', 'template',
        'recipient', 'subject', 'body', 'status', 'provider', 'error_message',
    ];

    public function guest()
    {
        return $this->belongsTo(\App\Modules\Guests\Models\Guest::class);
    }
}
