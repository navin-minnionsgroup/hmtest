<?php

namespace App\Modules\FrontDesk\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Reservations\Models\Reservation;
use App\Modules\Rooms\Models\Room;
use Illuminate\View\View;

class FrontDeskController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->hasPermission('reservations.view'), 403);
        $today = now()->toDateString();

        $arrivals = Reservation::with(['guest', 'roomType', 'reservationRooms.room'])
            ->whereDate('arrival_date', $today)
            ->whereIn('booking_status', ['pending', 'confirmed'])
            ->orderBy('reservation_number')->get();

        $departures = Reservation::with(['guest', 'roomType', 'reservationRooms.room'])
            ->whereDate('departure_date', $today)
            ->where('booking_status', 'checked_in')
            ->get();

        $inHouse = Reservation::with(['guest', 'roomType', 'reservationRooms.room'])
            ->where('booking_status', 'checked_in')
            ->orderBy('departure_date')->get();

        $pendingPayments = Reservation::whereIn('booking_status', ['pending', 'confirmed', 'checked_in'])
            ->where('balance_amount', '>', 0)
            ->orderBy('balance_amount', 'desc')->take(10)->get();

        $roomsReady = Room::where('housekeeping_status', 'ready')->where('occupancy_status', 'available')->count();
        $roomsAwaiting = Room::whereIn('housekeeping_status', ['dirty', 'cleaning'])->count();

        return view('frontdesk.index', compact('arrivals', 'departures', 'inHouse', 'pendingPayments', 'roomsReady', 'roomsAwaiting', 'today'));
    }
}
