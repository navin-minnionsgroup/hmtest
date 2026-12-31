<?php

namespace App\Modules\Housekeeping\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\TenantContext;
use App\Modules\Housekeeping\Models\HousekeepingLinen;
use App\Modules\Housekeeping\Models\HousekeepingTask;
use App\Modules\Housekeeping\Models\LostAndFoundItem;
use App\Modules\Housekeeping\Services\HousekeepingService;
use App\Modules\Rooms\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HousekeepingController extends Controller
{
    public function __construct(private HousekeepingService $service) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', HousekeepingTask::class);
        $query = HousekeepingTask::with(['room.roomType', 'assignee'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('assigned_to'), fn ($q) => $q->where('assigned_to', $request->input('assigned_to')))
            ->latest();
        $tasks = $query->paginate(20)->withQueryString();
        $staff = User::where('tenant_id', auth()->user()->tenant_id)->orderBy('name')->get();
        $stats = [
            'pending' => HousekeepingTask::where('status', 'pending')->count(),
            'cleaning' => HousekeepingTask::where('status', 'cleaning')->count(),
            'awaiting_inspection' => HousekeepingTask::where('status', 'cleaned')->count(),
            'ready_today' => HousekeepingTask::where('status', 'ready')->whereDate('updated_at', today())->count(),
        ];

        return view('housekeeping.index', compact('tasks', 'staff', 'stats'));
    }

    public function createTask(Request $request): RedirectResponse
    {
        $this->authorize('manage', HousekeepingTask::class);
        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'task_type' => ['nullable', Rule::in(['checkout_cleaning', 'stayover', 'deep_clean', 'inspection'])],
            'priority' => ['nullable', Rule::in(['low', 'normal', 'high'])],
        ]);
        $room = Room::whereKey($data['room_id'])->firstOrFail();
        $task = $this->service->createTaskForRoom($room, null, $data['task_type'] ?? 'deep_clean');
        $task->update(['priority' => $data['priority'] ?? 'normal']);
        $room->update(['housekeeping_status' => 'dirty']);

        return redirect()->route('housekeeping.show', $task)->with('status', 'Housekeeping task created.');
    }

    public function show(HousekeepingTask $task): View
    {
        $this->authorize('view', $task);
        $task->load(['room.roomType', 'assignee', 'inspector', 'logs', 'checklistItems', 'reservation']);
        $staff = User::where('tenant_id', auth()->user()->tenant_id)->orderBy('name')->get();

        return view('housekeeping.show', compact('task', 'staff'));
    }

    public function assign(Request $request, HousekeepingTask $task): RedirectResponse
    {
        $this->authorize('manage', $task);
        $data = $request->validate(['assigned_to' => ['required', 'exists:users,id']]);
        $this->service->assign($task, (int) $data['assigned_to']);

        return back()->with('status', 'Task assigned.');
    }

    public function start(HousekeepingTask $task): RedirectResponse
    {
        $this->authorize('update', $task);
        $this->service->startCleaning($task);

        return back()->with('status', 'Cleaning started. Room housekeeping status is now “cleaning”.');
    }

    public function cleaned(HousekeepingTask $task): RedirectResponse
    {
        $this->authorize('update', $task);
        $this->service->markCleaned($task);

        return back()->with('status', 'Marked cleaned — awaiting supervisor inspection.');
    }

    public function inspect(HousekeepingTask $task): RedirectResponse
    {
        $this->authorize('inspect', $task);
        $this->service->inspect($task, auth()->id());

        return back()->with('status', 'Inspection passed. Task can now be marked ready.');
    }

    public function reject(Request $request, HousekeepingTask $task): RedirectResponse
    {
        $this->authorize('inspect', $task);
        $this->service->rejectInspection($task, $request->input('note'));

        return back()->with('status', 'Inspection rejected — room sent back for cleaning.');
    }

    public function ready(HousekeepingTask $task): RedirectResponse
    {
        $this->authorize('inspect', $task);
        $this->service->markReady($task);

        return back()->with('status', 'Room is ready.');
    }

    public function toggleChecklist(Request $request, HousekeepingTask $task): RedirectResponse
    {
        $this->authorize('update', $task);
        $data = $request->validate(['item_id' => ['required', 'exists:housekeeping_checklist_items,id']]);
        $item = $task->checklistItems()->whereKey($data['item_id'])->firstOrFail();
        $item->update(['is_checked' => ! $item->is_checked]);

        return back()->with('status', 'Checklist updated.');
    }

    // --- Lost & found ----------------------------------------------------

    public function lostFound(Request $request): View
    {
        $this->authorize('viewAny', HousekeepingTask::class);
        $items = LostAndFoundItem::with('room')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->latest('found_at')->paginate(15)->withQueryString();
        $rooms = Room::orderBy('room_number')->get();

        return view('housekeeping.lostfound', compact('items', 'rooms'));
    }

    public function storeLostFound(Request $request): RedirectResponse
    {
        $this->authorize('update', HousekeepingTask::class);
        $data = $request->validate([
            'item_name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'found_location' => ['nullable', 'string', 'max:160'],
            'found_at' => ['nullable', 'date'],
            'found_by' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string'],
        ]);
        LostAndFoundItem::create(array_merge($data, [
            'tenant_id' => auth()->user()->tenant_id, 'property_id' => TenantContext::$propertyId,
            'found_at' => $data['found_at'] ?? now(), 'status' => 'stored', 'created_by' => auth()->id(),
        ]));

        return back()->with('status', 'Lost & found item recorded.');
    }

    public function updateLostFound(Request $request, LostAndFoundItem $item): RedirectResponse
    {
        $this->authorize('manage', HousekeepingTask::class);
        $data = $request->validate([
            'status' => ['required', Rule::in(['stored', 'returned', 'disposed'])],
            'handed_to' => ['nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string'],
        ]);
        $item->update($data);

        return back()->with('status', 'Lost & found item updated.');
    }

    // --- Linen ------------------------------------------------------------

    public function linen(): View
    {
        $this->authorize('viewAny', HousekeepingTask::class);
        $linen = HousekeepingLinen::orderBy('item_name')->get();

        return view('housekeeping.linen', compact('linen'));
    }

    public function storeLinen(Request $request): RedirectResponse
    {
        $this->authorize('manage', HousekeepingTask::class);
        $data = $request->validate([
            'item_name' => ['required', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
            'quantity_on_hand' => ['required', 'integer', 'min:0'],
            'par_level' => ['required', 'integer', 'min:0'],
        ]);
        HousekeepingLinen::create(array_merge($data, [
            'tenant_id' => auth()->user()->tenant_id, 'property_id' => TenantContext::$propertyId,
        ]));

        return back()->with('status', 'Linen item added.');
    }

    public function updateLinen(Request $request, HousekeepingLinen $linen): RedirectResponse
    {
        $this->authorize('manage', HousekeepingTask::class);
        $data = $request->validate([
            'quantity_on_hand' => ['required', 'integer', 'min:0'],
            'par_level' => ['required', 'integer', 'min:0'],
        ]);
        $linen->update($data);

        return back()->with('status', 'Linen counts updated.');
    }
}
