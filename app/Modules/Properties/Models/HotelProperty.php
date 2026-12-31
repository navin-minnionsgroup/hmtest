<?php

namespace App\Modules\Properties\Models;

use App\Modules\Core\Models\BaseModel;
use App\Modules\Rooms\Models\Room;
use App\Modules\Rooms\Models\RoomType;
use Illuminate\Database\Eloquent\SoftDeletes;

class HotelProperty extends BaseModel
{
    use SoftDeletes;

    protected $table = 'properties';

    protected $fillable = [
        'tenant_id', 'code', 'name', 'legal_name', 'logo_path', 'address_line1', 'address_line2',
        'city', 'state', 'country', 'pin_code', 'phone', 'email', 'website', 'gstin', 'pan',
        'currency', 'timezone', 'check_in_time', 'check_out_time', 'invoice_prefix',
        'registration_details', 'status',
    ];

    public function settings()
    {
        return $this->hasOne(PropertySetting::class, 'property_id');
    }

    public function roomTypes()
    {
        return $this->hasMany(RoomType::class, 'property_id');
    }

    public function rooms()
    {
        return $this->hasMany(Room::class, 'property_id');
    }
}
