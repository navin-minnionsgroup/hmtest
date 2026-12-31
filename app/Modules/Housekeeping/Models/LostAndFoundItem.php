<?php

namespace App\Modules\Housekeeping\Models;

use App\Modules\Core\Models\BaseModel;
use App\Modules\Rooms\Models\Room;
use Illuminate\Database\Eloquent\SoftDeletes;

class LostAndFoundItem extends BaseModel
{
    use SoftDeletes;

    public bool $propertyScoped = true;

    protected $fillable = [
        'tenant_id', 'property_id', 'room_id', 'item_name', 'description', 'found_location',
        'found_at', 'found_by', 'status', 'handed_to', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return ['found_at' => 'datetime'];
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }
}
