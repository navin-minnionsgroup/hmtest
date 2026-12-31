<?php

namespace App\Modules\Reservations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Models\Payment;
use App\Modules\Core\TenantContext;
use App\Modules\Inventory\Services\AvailabilityService;
use App\Modules\Reservations\Http\Requests\ReservationRequest;
use App\Modules\Reservations\Models\Reservation;
use App\Modules\Reservations\Models\ReservationRoom;
use App\Modules\Reservations\Services\ReservationService;
use App\Modules\Rooms\Models\Room;
use App\Modules\Rooms\Models\RoomType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function __construct(private ReservationService $service, private AvailabilityService $availability) {}

    public function index(Request $request): View
    {
        abort_unless(auth()->user()->hasPermission('reservations.view'), 403);
        $query = Reservation::with(['guest', 'roomType', 'reservationRooms.room'])
            ->when($request->filled('search'), fn ($q) => $q->where(function ($w) use ($request) {
                $s = $request->input('search');
                $w->where('reservation_number', 'like', "%{$s}%")
                    ->orWhereHas('guest', fn ($g) => $g->where('first_name', 'like', "%{$s}%")->orWhere('mobile', 'like', "%{$s}%"));
            }))
            ->when($request->filled('status'), fn ($q) => $q->where('booking_status', $request->input('status')))
            ->when($request->filled('source'), fn ($q) => $q->where('source', $request->input('source')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('arrival_date', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('departure_date', '<=', $request->input('to')))
            ->latest('arrival_date');
        $reservations = $query->paginate(15)->withQueryString();

        return view('reservations.index', compact('reservations'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Reservation::class);
        $types = RoomType::where('is_active', true)->orderBy('name')->get();
        $rooms = Room::where('is_active', true)->orderBy('room_number')->get();

        return view('reservations.create', compact('types', 'rooms'));
    }

    public function store(ReservationRequest $request): RedirectResponse
    {
        $reservation = $this->service->create(
            $request->validated(),
            auth()->user()->tenant_id,
            TenantContext::$propertyId,
            auth()->id()
        );

        return redirect()->route('reservations.show', $reservation)->with('status', "Reservation {$reservation->reservation_number} created.");
    }

    public function show(Reservation $reservation): View
    {
        $this->authorize('view', $reservation);
        $reservation->load(['guest', 'roomType', 'ratePlan', 'reservationRooms.room', 'statusHistories', 'notes', 'folio.items', 'folio.payments']);
        $freeRooms = Room::where('room_type_id', $reservation->room_type_id)->where('is_active', true)->orderBy('room_number')->get();

        return view('reservations.show', compact('reservation', 'freeRooms'));
    }

    public function edit(Reservation $reservation): View
    {
        $this->authorize('update', $reservation);
        $types = RoomType::where('is_active', true)->orderBy('name')->get();
        $rooms = Room::where('is_active', true)->orderBy('room_number')->get();

        return view('reservations.edit', compact('reservation', 'types', 'rooms'));
    }

    public function update(ReservationRequest $request, Reservation $reservation): RedirectResponse
    {
        $this->authorize('update', $reservation);
        $this->service->modify($reservation, $request->validated());

        return redirect()->route('reservations.show', $reservation)->with('status', 'Reservation updated.');
    }

    public function destroy(Reservation $reservation): RedirectResponse
    {
        $this->authorize('cancel', $reservation);
        $this->service->cancel($reservation, 'Deleted via reservation list.');

        return redirect()->route('reservations.index')->with('status', 'Reservation cancelled.');
    }

    public function cancel(Request $request, Reservation $reservation): RedirectResponse
    {
        $this->authorize('cancel', $reservation);
        $this->service->cancel($reservation, $request->input('reason'));

        return redirect()->route('reservations.show', $reservation)->with('status', 'Reservation cancelled and inventory released.');
    }

    public function confirm(Reservation $reservation): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('reservations.edit'), 403);
        $this->service->transition($reservation, 'confirmed', 'Reservation confirmed.');

        return back()->with('status', 'Reservation confirmed.');
    }

    public function noShow(Reservation $reservation): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('reservations.edit'), 403);
        $this->service->transition($reservation, 'no_show', 'Guest did not arrive.');

        return back()->with('status', 'Marked as no-show; inventory released.');
    }

    public function checkIn(Request $request, Reservation $reservation): RedirectResponse
    {
        $this->authorize('checkin', $reservation);
        $roomId = $request->input('room_id') ? (int) $request->input('room_id') : null;
        if ($roomId) {
            $rr = $reservation->reservationRooms()->whereNull('room_id')->first() ?? $reservation->reservationRooms()->first();
            if ($rr) {
                $this->service->assignRoom($rr, $roomId);
            }
        }
        $this->service->checkIn($reservation->fresh());

        return back()->with('status', 'Guest checked in.');
    }

    public function checkOut(Request $request, Reservation $reservation): RedirectResponse
    {
        $this->authorize('checkout', $reservation);
        $data = $request->validate([
            'payment_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', Rule::in(Payment::METHODS)],
            'payment_reference' => ['nullable', 'string', 'max:120'],
        ]);
        $payment = ! empty($data['payment_amount'])
            ? ['amount' => $data['payment_amount'], 'method' => $data['payment_method'] ?? 'cash', 'reference' => $data['payment_reference'] ?? null]
            : null;
        $this->service->checkOut($reservation, $payment, auth()->id());

        return back()->with('status', 'Guest checked out. Room marked dirty for housekeeping.');
    }

    public function assignRoom(Request $request, Reservation $reservation): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('reservations.edit'), 403);
        $data = $request->validate([
            'reservation_room_id' => ['required', 'exists:reservation_rooms,id'],
            'room_id' => ['required', 'exists:rooms,id'],
        ]);
        $rr = ReservationRoom::withoutGlobalScopes()->whereKey($data['reservation_room_id'])->where('reservation_id', $reservation->id)->firstOrFail();
        $this->service->assignRoom($rr, (int) $data['room_id']);

        return back()->with('status', 'Room assigned.');
    }

    public function addNote(Request $request, Reservation $reservation): RedirectResponse
    {
        $this->authorize('view', $reservation);
        $data = $request->validate(['note' => ['required', 'string', 'max:1000']]);
        $reservation->notes()->create([
            'tenant_id' => $reservation->tenant_id, 'property_id' => $reservation->property_id,
            'note' => $data['note'], 'created_by' => auth()->id(),
        ]);

        return back()->with('status', 'Note added.');
    }

    /** Live availability for the booking form (JSON). */
    public function availability(Request $request): JsonResponse
    {
        abort_unless(auth()->user()->hasPermission('reservations.view'), 403);
        $data = $request->validate([
            'room_type_id' => ['required', 'exists:room_types,id'],
            'arrival_date' => ['required', 'date'],
            'departure_date' => ['required', 'date', 'after:arrival_date'],
        ]);
        $count = $this->availability->getAvailableCount(
            TenantContext::$propertyId, (int) $data['room_type_id'], $data['arrival_date'], $data['departure_date']
        );
        $perDate = $this->availability->calculateAvailableInventory(
            TenantContext::$propertyId, (int) $data['room_type_id'], $data['arrival_date'], $data['departure_date']
        );

        return response()->json(['available' => $count, 'per_date' => $perDate]);
    }

    /**
     * Calendar drag-and-drop target: move dates and/or room assignment.
     * Goes through the same transactional validation as a normal edit (§8).
     */
    public function move(Request $request, Reservation $reservation): JsonResponse
    {
        $this->authorize('update', $reservation);
        $data = $request->validate([
            'arrival_date' => ['nullable', 'date'],
            'room_id' => ['nullable', 'exists:rooms,id'],
        ]);
        $nights = $reservation->nights;
        $arrival = isset($data['arrival_date']) ? \Carbon\Carbon::parse($data['arrival_date']) : \Carbon\Carbon::parse($reservation->arrival_date);
        $departure = $arrival->copy()->addDays($nights);

        if (! empty($data['room_id'])) {
            $rr = $reservation->reservationRooms()->first();
            $this->service->assignRoom($rr, (int) $data['room_id']);
        }
        $this->service->modify($reservation->fresh(), [
            'room_type_id' => $reservation->room_type_id,
            'arrival_date' => $arrival->toDateString(),
            'departure_date' => $departure->toDateString(),
            'adults' => $reservation->adults, 'children' => $reservation->children,
            'rooms_count' => $reservation->rooms_count,
        ]);

        return response()->json(['status' => 'moved', 'reservation' => $reservation->fresh()->reservation_number]);
    }
}
