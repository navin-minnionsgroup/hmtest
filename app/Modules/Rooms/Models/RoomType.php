<?php

namespace App\Modules\Rooms\Models;

use App\Modules\Core\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class RoomType extends BaseModel
{
    use SoftDeletes;

    public bool $propertyScoped = true;

    protected $fillable = [
        'tenant_id', 'property_id', 'name', 'code', 'description', 'max_occupancy', 'adult_capacity',
        'child_capacity', 'base_occupancy', 'bed_configuration', 'base_rate', 'extra_adult_charge',
        'extra_child_charge', 'images', 'is_active',
    ];

    protected function casts(): array
    {
        return ['images' => 'array', 'is_active' => 'boolean'];
    }

    public function rooms()
    {
        return $this->hasMany(Room::class);
    }

    public function amenities()
    {
        return $this->belongsToMany(RoomAmenity::class, 'room_type_amenities');
    }
}
