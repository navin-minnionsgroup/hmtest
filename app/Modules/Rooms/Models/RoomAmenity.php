<?php

namespace App\Modules\Rooms\Models;

use App\Modules\Core\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class RoomAmenity extends BaseModel
{
    use SoftDeletes;

    protected $fillable = ['tenant_id', 'name', 'icon', 'is_active'];
}
