<?php

namespace App\Modules\Rooms\Services;

use App\Modules\Rooms\Models\Room;
use App\Modules\Rooms\Models\RoomStatusHistory;
use Illuminate\Support\Facades\DB;

class RoomService
{
    public function updateStatus(Room $room, string $field, string $value): Room
    {
        return DB::transaction(function () use ($room, $field, $value) {
            $old = $room->{$field};
            if ($old === $value) {
                return $room;
            }
            $room->update([$field => $value]);
            RoomStatusHistory::withoutGlobalScopes()->create([
                'tenant_id' => $room->tenant_id,
                'property_id' => $room->property_id,
                'room_id' => $room->id,
                'field' => $field,
                'old_value' => $old,
                'new_value' => $value,
                'changed_by' => auth()->id(),
            ]);

            return $room->fresh();
        });
    }
}
