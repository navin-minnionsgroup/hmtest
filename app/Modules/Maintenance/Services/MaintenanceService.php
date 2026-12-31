<?php

namespace App\Modules\Maintenance\Services;

use App\Modules\Maintenance\Models\MaintenanceLog;
use App\Modules\Maintenance\Models\MaintenanceTicket;
use App\Modules\Rooms\Models\Room;
use App\Modules\Rooms\Services\RoomService;
use Illuminate\Support\Facades\DB;

class MaintenanceService
{
    public function __construct(private RoomService $rooms) {}

    /**
     * Marking a room out of order removes it from sellable inventory —
     * AvailabilityService already excludes occupancy_status out_of_order —
     * and the change is recorded in room history (§13).
     */
    public function markRoomOutOfOrder(Room $room): void
    {
        DB::transaction(function () use ($room) {
            $this->rooms->updateStatus($room, 'occupancy_status', 'out_of_order');
            $this->rooms->updateStatus($room->fresh(), 'maintenance_status', 'out_of_order');
        });
    }

    public function restoreRoom(Room $room): void
    {
        DB::transaction(function () use ($room) {
            if ($room->occupancy_status === 'out_of_order') {
                $this->rooms->updateStatus($room, 'occupancy_status', 'available');
            }
            $this->rooms->updateStatus($room->fresh(), 'maintenance_status', 'ok');
        });
    }

    public function log(MaintenanceTicket $ticket, string $action, ?string $note = null): void
    {
        MaintenanceLog::withoutGlobalScopes()->create([
            'tenant_id' => $ticket->tenant_id, 'property_id' => $ticket->property_id,
            'maintenance_ticket_id' => $ticket->id, 'action' => $action, 'note' => $note, 'user_id' => auth()->id(),
        ]);
    }
}
