<?php

namespace App\Livewire;

use App\Modules\Rooms\Models\Room;
use App\Modules\Rooms\Services\RoomService;
use Livewire\Component;

class RoomsNeedingAttention extends Component
{
    public function markReady(int $roomId, RoomService $service): void
    {
        $room = Room::findOrFail($roomId);
        abort_unless(auth()->user()->hasPermission('rooms.manage') || auth()->user()->hasPermission('housekeeping.update'), 403);
        $service->updateStatus($room, 'housekeeping_status', 'ready');
    }

    public function render()
    {
        $rooms = Room::with('roomType')
            ->whereIn('housekeeping_status', ['dirty', 'cleaning'])
            ->latest('updated_at')
            ->take(6)
            ->get();

        return view('livewire.rooms-needing-attention', compact('rooms'));
    }
}
