<?php

namespace App\Modules\Guests\Models;

use App\Modules\Core\Models\BaseModel;

class GuestCommunication extends BaseModel
{
    protected $table = 'guest_communication_histories';

    protected $fillable = ['tenant_id', 'property_id', 'guest_id', 'channel', 'direction', 'subject', 'message', 'status', 'created_by'];
}
