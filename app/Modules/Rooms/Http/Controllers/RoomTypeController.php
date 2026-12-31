<?php

namespace App\Modules\Rooms\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\TenantContext;
use App\Modules\Rooms\Http\Requests\RoomTypeRequest;
use App\Modules\Rooms\Models\RoomType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomTypeController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(auth()->user()->hasPermission('rooms.view'), 403);
        $query = RoomType::withCount('rooms');
        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->input('search').'%');
        }
        $roomTypes = $query->latest()->paginate(15)->withQueryString();

        return view('rooms.types.index', compact('roomTypes'));
    }

    public function create(): View
    {
        abort_unless(auth()->user()->hasPermission('rooms.manage'), 403);

        return view('rooms.types.create');
    }

    public function store(RoomTypeRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);
        RoomType::create(array_merge($data, [
            'tenant_id' => auth()->user()->tenant_id,
            'property_id' => TenantContext::$propertyId,
        ]));

        return redirect()->route('room-types.index')->with('status', 'Room type created.');
    }

    public function edit(RoomType $roomType): View
    {
        abort_unless(auth()->user()->hasPermission('rooms.manage'), 403);

        return view('rooms.types.edit', compact('roomType'));
    }

    public function update(RoomTypeRequest $request, RoomType $roomType): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('rooms.manage'), 403);
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $roomType->update($data);

        return redirect()->route('room-types.index')->with('status', 'Room type updated.');
    }

    public function destroy(RoomType $roomType): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('rooms.manage'), 403);
        $roomType->delete();

        return redirect()->route('room-types.index')->with('status', 'Room type deleted.');
    }
}
