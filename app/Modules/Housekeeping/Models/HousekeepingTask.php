<?php

namespace App\Modules\Housekeeping\Models;

use App\Models\User;
use App\Modules\Core\Models\BaseModel;
use App\Modules\Reservations\Models\Reservation;
use App\Modules\Rooms\Models\Room;
use Illuminate\Database\Eloquent\SoftDeletes;

class HousekeepingTask extends BaseModel
{
    use SoftDeletes;

    public bool $propertyScoped = true;

    public const STATUSES = ['pending', 'assigned', 'cleaning', 'cleaned', 'inspected', 'ready', 'cancelled'];

    public const DEFAULT_CHECKLIST = [
        'Bed made with fresh linen', 'Towels replaced', 'Bathroom cleaned & sanitised',
        'Floor vacuumed/mopped', 'Amenities restocked', 'Trash removed', 'Air-conditioning checked', 'Room smells fresh',
    ];

    protected $fillable = [
        'tenant_id', 'property_id', 'room_id', 'reservation_id', 'assigned_to', 'task_type',
        'status', 'priority', 'started_at', 'completed_at', 'inspected_at', 'inspected_by', 'notes',
    ];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'completed_at' => 'datetime', 'inspected_at' => 'datetime'];
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function inspector()
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }

    public function logs()
    {
        return $this->hasMany(HousekeepingTaskLog::class)->latest();
    }

    public function checklistItems()
    {
        return $this->hasMany(HousekeepingChecklistItem::class);
    }
}
