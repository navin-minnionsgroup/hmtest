<?php

namespace App\Modules\Reservations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\TenantContext;
use App\Modules\Reservations\Models\Reservation;
use App\Modules\Rooms\Models\Room;
use App\Modules\Rooms\Models\RoomType;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    /**
     * Week board: rows = room types, columns = 7 days from $start.
     * Cells list overlapping reservations; empty cells link to a prefilled
     * booking form; blocks are draggable onto other cells (validated server-side).
     */
    public function index(Request $request): View
    {
        abort_unless(auth()->user()->hasPermission('reservations.view'), 403);
        $start = $request->filled('date') ? Carbon::parse($request->input('date'))->startOfWeek(Carbon::MONDAY) : now()->startOfWeek(Carbon::MONDAY);
        $days = collect(range(0, 6))->map(fn ($i) => $start->copy()->addDays($i));
        $end = $start->copy()->addDays(7);

        $types = RoomType::where('is_active', true)->orderBy('name')->get();
        $typeIds = $types->pluck('id');
        $reservations = Reservation::with(['guest', 'reservationRooms.room'])
            ->whereIn('room_type_id', $typeIds)
            ->where('booking_status', '!=', 'cancelled')
            ->whereDate('arrival_date', '<', $end->toDateString())
            ->whereDate('departure_date', '>', $start->toDateString())
            ->get();

        $roomsByType = Room::whereIn('room_type_id', $typeIds)
            ->where('is_active', true)->orderBy('room_number')->get()->groupBy('room_type_id');

        return view('reservations.calendar', compact('types', 'reservations', 'days', 'start', 'roomsByType'));
    }
}
