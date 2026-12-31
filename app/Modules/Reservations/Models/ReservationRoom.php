<?php

namespace App\Modules\Reservations\Models;

use App\Modules\Core\Models\BaseModel;
use App\Modules\Guests\Models\Guest;
use App\Modules\Rooms\Models\Room;
use App\Modules\Rooms\Models\RoomType;

class ReservationRoom extends BaseModel
{
    public bool $propertyScoped = true;

    protected $fillable = ['tenant_id', 'property_id', 'reservation_id', 'room_type_id', 'room_id', 'guest_id', 'adults', 'children'];

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }

    public function guest()
    {
        return $this->belongsTo(Guest::class);
    }
}
