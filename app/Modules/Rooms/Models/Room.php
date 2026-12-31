<?php

namespace App\Modules\Rooms\Models;

use App\Modules\Core\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends BaseModel
{
    use SoftDeletes;

    public bool $propertyScoped = true;

    public const OCCUPANCY_STATUSES = ['available', 'occupied', 'reserved', 'dirty', 'cleaning', 'inspected', 'out_of_order', 'out_of_service'];

    public const HOUSEKEEPING_STATUSES = ['dirty', 'cleaning', 'clean', 'inspected', 'ready'];

    protected $fillable = [
        'tenant_id', 'property_id', 'room_type_id', 'room_number', 'floor', 'building',
        'occupancy_status', 'housekeeping_status', 'maintenance_status', 'is_active', 'notes',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }

    public function statusHistories()
    {
        return $this->hasMany(RoomStatusHistory::class);
    }
}
