<?php

namespace App\Modules\Reservations\Models;

use App\Modules\Billing\Models\Folio;
use App\Modules\Core\Models\BaseModel;
use App\Modules\Guests\Models\Guest;
use App\Modules\Rates\Models\RatePlan;
use App\Modules\Rooms\Models\RoomType;
use Illuminate\Database\Eloquent\SoftDeletes;

class Reservation extends BaseModel
{
    use SoftDeletes;

    public bool $propertyScoped = true;

    public const ACTIVE_STATUSES = ['pending', 'confirmed', 'checked_in', 'on_hold'];

    public const STATUSES = ['pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled', 'no_show', 'on_hold'];

    public const SOURCES = [
        'walk_in' => 'Walk-in', 'phone' => 'Phone', 'hotel_website' => 'Hotel website',
        'booking_com' => 'Booking.com', 'expedia' => 'Expedia', 'airbnb' => 'Airbnb',
        'other_ota' => 'Other OTA', 'corporate' => 'Corporate', 'travel_agent' => 'Travel agent',
        'aiosell' => 'AiOSELL', 'manual' => 'Manual booking',
    ];

    protected $fillable = [
        'tenant_id', 'property_id', 'reservation_number', 'external_booking_id', 'guest_id',
        'room_type_id', 'rate_plan_id', 'source', 'arrival_date', 'departure_date', 'nights',
        'adults', 'children', 'rooms_count', 'room_rate', 'discount_amount', 'tax_amount',
        'total_amount', 'advance_payment', 'balance_amount', 'booking_status', 'payment_status',
        'special_requests', 'internal_notes', 'checked_in_at', 'checked_out_at', 'created_by',
    ];

    protected function casts(): array
    {
        return ['arrival_date' => 'date', 'departure_date' => 'date', 'checked_in_at' => 'datetime', 'checked_out_at' => 'datetime'];
    }

    public function guest()
    {
        return $this->belongsTo(Guest::class);
    }

    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }

    public function ratePlan()
    {
        return $this->belongsTo(RatePlan::class);
    }

    public function reservationRooms()
    {
        return $this->hasMany(ReservationRoom::class);
    }

    public function reservationGuests()
    {
        return $this->hasMany(ReservationGuest::class);
    }

    public function guests()
    {
        return $this->belongsToMany(Guest::class, 'reservation_guests')->withPivot('is_primary')->withTimestamps();
    }

    public function statusHistories()
    {
        return $this->hasMany(ReservationStatusHistory::class)->latest();
    }

    public function notes()
    {
        return $this->hasMany(ReservationNote::class)->latest();
    }

    public function folio()
    {
        return $this->hasOne(Folio::class);
    }

    public function isActive(): bool
    {
        return in_array($this->booking_status, self::ACTIVE_STATUSES, true);
    }

    public function getAssignedRoomNumbersAttribute(): string
    {
        return $this->reservationRooms->map(fn ($r) => $r->room?->room_number ?? '—')->implode(', ');
    }
}
