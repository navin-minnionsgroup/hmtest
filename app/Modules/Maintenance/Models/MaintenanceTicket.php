<?php

namespace App\Modules\Maintenance\Models;

use App\Models\User;
use App\Modules\Core\Models\BaseModel;
use App\Modules\Rooms\Models\Room;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaintenanceTicket extends BaseModel
{
    use SoftDeletes;

    public bool $propertyScoped = true;

    public const PRIORITIES = ['low', 'medium', 'high', 'critical'];

    public const STATUSES = ['open', 'in_progress', 'completed', 'cancelled'];

    protected $fillable = [
        'tenant_id', 'property_id', 'room_id', 'maintenance_category_id', 'maintenance_asset_id',
        'title', 'description', 'priority', 'status', 'reported_by', 'assigned_to', 'reported_at',
        'completed_at', 'parts_cost', 'labour_cost', 'attachments', 'room_out_of_order',
    ];

    protected function casts(): array
    {
        return ['reported_at' => 'datetime', 'completed_at' => 'datetime', 'attachments' => 'array', 'room_out_of_order' => 'boolean'];
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function category()
    {
        return $this->belongsTo(MaintenanceCategory::class, 'maintenance_category_id');
    }

    public function asset()
    {
        return $this->belongsTo(MaintenanceAsset::class, 'maintenance_asset_id');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function logs()
    {
        return $this->hasMany(MaintenanceLog::class)->latest();
    }
}
