<?php

namespace App\Http\Controllers;

use App\Modules\Core\TenantContext;
use App\Modules\Properties\Models\HotelProperty;
use App\Modules\Rooms\Models\Room;
use App\Modules\Rooms\Models\RoomType;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $propertyId = TenantContext::$propertyId;
        $stats = [
            'properties' => auth()->user()->accessibleProperties()->count(),
            'rooms' => auth()->user()->is_saas_admin && ! $propertyId ? Room::withoutGlobalScopes()->count() : Room::count(),
            'room_types' => RoomType::count(),
            'available' => Room::where('occupancy_status', 'available')->count(),
            'occupied' => Room::where('occupancy_status', 'occupied')->count(),
            'ready' => Room::where('housekeeping_status', 'ready')->count(),
            'dirty' => Room::whereIn('housekeeping_status', ['dirty', 'cleaning'])->count(),
            'out_of_order' => Room::where('occupancy_status', 'out_of_order')->count(),
        ];
        $recentRooms = Room::with('roomType')->latest('updated_at')->take(8)->get();
        $currentProperty = $propertyId ? HotelProperty::withoutGlobalScopes()->find($propertyId) : null;

        return view('dashboard', compact('stats', 'recentRooms', 'currentProperty'));
    }
}
