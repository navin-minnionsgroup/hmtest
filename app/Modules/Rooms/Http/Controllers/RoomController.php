<?php

namespace App\Modules\Rooms\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\TenantContext;
use App\Modules\Rooms\Http\Requests\RoomRequest;
use App\Modules\Rooms\Models\Room;
use App\Modules\Rooms\Models\RoomType;
use App\Modules\Rooms\Services\RoomService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function __construct(private RoomService $service) {}

    public function index(Request $request): View
    {
        abort_unless(auth()->user()->hasPermission('rooms.view'), 403);
        $query = Room::with('roomType')->latest('room_number');
        if ($request->filled('search')) {
            $query->where('room_number', 'like', '%'.$request->input('search').'%');
        }
        if ($request->filled('room_type_id')) {
            $query->where('room_type_id', $request->input('room_type_id'));
        }
        if ($request->filled('floor')) {
            $query->where('floor', $request->input('floor'));
        }
        if ($request->filled('occupancy_status')) {
            $query->where('occupancy_status', $request->input('occupancy_status'));
        }
        if ($request->filled('housekeeping_status')) {
            $query->where('housekeeping_status', $request->input('housekeeping_status'));
        }
        $rooms = $query->paginate(24)->withQueryString();
        $types = RoomType::orderBy('name')->get();
        $floors = Room::distinct()->pluck('floor')->filter()->values();
        $view = $request->input('view', 'list');

        return view('rooms.index', compact('rooms', 'types', 'floors', 'view'));
    }

    public function create(): View
    {
        $this->authorize('create', Room::class);
        $types = RoomType::orderBy('name')->get();

        return view('rooms.create', compact('types'));
    }

    public function store(RoomRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);
        Room::create(array_merge($data, [
            'tenant_id' => auth()->user()->tenant_id,
            'property_id' => TenantContext::$propertyId,
        ]));

        return redirect()->route('rooms.index')->with('status', 'Room created.');
    }

    public function edit(Room $room): View
    {
        $this->authorize('update', $room);
        $types = RoomType::orderBy('name')->get();

        return view('rooms.edit', compact('room', 'types'));
    }

    public function update(RoomRequest $request, Room $room): RedirectResponse
    {
        $this->authorize('update', $room);
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $oldOccupancy = $room->occupancy_status;
        $oldHk = $room->housekeeping_status;
        $room->update($data);
        if ($oldOccupancy !== $room->occupancy_status) {
            $this->service->updateStatus($room->fresh(), 'occupancy_status', $room->occupancy_status);
        } elseif ($oldHk !== $room->housekeeping_status) {
            $this->service->updateStatus($room->fresh(), 'housekeeping_status', $room->housekeeping_status);
        }

        return redirect()->route('rooms.index')->with('status', 'Room updated.');
    }

    public function destroy(Room $room): RedirectResponse
    {
        $this->authorize('delete', $room);
        $room->delete();

        return redirect()->route('rooms.index')->with('status', 'Room deleted.');
    }

    public function updateStatus(Request $request, Room $room, RoomService $service): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('rooms.manage') || auth()->user()->hasPermission('housekeeping.update'), 403);
        $data = $request->validate([
            'field' => ['required', \Illuminate\Validation\Rule::in(['occupancy_status', 'housekeeping_status', 'maintenance_status'])],
            'value' => ['required', 'string', 'max:32'],
        ]);
        $allowed = [
            'occupancy_status' => Room::OCCUPANCY_STATUSES,
            'housekeeping_status' => Room::HOUSEKEEPING_STATUSES,
            'maintenance_status' => ['ok', 'out_of_order', 'under_maintenance'],
        ];
        abort_unless(in_array($data['value'], $allowed[$data['field']], true), 422);
        $service->updateStatus($room, $data['field'], $data['value']);

        return back()->with('status', 'Room status updated.');
    }
}
