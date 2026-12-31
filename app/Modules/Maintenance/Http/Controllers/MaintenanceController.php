<?php

namespace App\Modules\Maintenance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\TenantContext;
use App\Modules\Maintenance\Models\MaintenanceCategory;
use App\Modules\Maintenance\Models\MaintenanceTicket;
use App\Modules\Maintenance\Services\MaintenanceService;
use App\Modules\Rooms\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    public function __construct(private MaintenanceService $service) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', MaintenanceTicket::class);
        $tickets = MaintenanceTicket::with(['room', 'category', 'assignee'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->input('priority')))
            ->when($request->filled('room_id'), fn ($q) => $q->where('room_id', $request->input('room_id')))
            ->latest('reported_at')
            ->paginate(15)->withQueryString();

        return view('maintenance.index', compact('tickets'));
    }

    public function create(): View
    {
        $this->authorize('create', MaintenanceTicket::class);
        $rooms = Room::orderBy('room_number')->get();
        $categories = MaintenanceCategory::where('is_active', true)->orderBy('name')->get();
        $staff = $this->assignableStaff();

        return view('maintenance.create', compact('rooms', 'categories', 'staff'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', MaintenanceTicket::class);
        $data = $this->validateTicket($request);
        $attachments = $this->storeAttachments($request);

        $ticket = DB::transaction(function () use ($data, $attachments, $request) {
            $ticket = MaintenanceTicket::create(array_merge($data, [
                'tenant_id' => auth()->user()->tenant_id, 'property_id' => TenantContext::$propertyId,
                'reported_by' => auth()->id(), 'reported_at' => now(),
                'attachments' => $attachments ?: null,
                'room_out_of_order' => $request->boolean('room_out_of_order'),
            ]));
            $this->service->log($ticket, 'created', $ticket->title);
            if ($ticket->room_out_of_order && $ticket->room) {
                $this->service->markRoomOutOfOrder($ticket->room);
                $this->service->log($ticket, 'room_out_of_order', "Room {$ticket->room->room_number} taken out of service.");
            }

            return $ticket;
        });

        return redirect()->route('maintenance.show', $ticket)->with('status', 'Maintenance ticket created.');
    }

    public function show(MaintenanceTicket $ticket): View
    {
        $this->authorize('view', $ticket);
        $ticket->load(['room', 'category', 'assignee', 'reporter', 'logs']);
        $staff = $this->assignableStaff();

        return view('maintenance.show', compact('ticket', 'staff'));
    }

    public function edit(MaintenanceTicket $ticket): View
    {
        $this->authorize('update', $ticket);
        $rooms = Room::orderBy('room_number')->get();
        $categories = MaintenanceCategory::where('is_active', true)->orderBy('name')->get();
        $staff = $this->assignableStaff();

        return view('maintenance.edit', compact('ticket', 'rooms', 'categories', 'staff'));
    }

    public function update(Request $request, MaintenanceTicket $ticket): RedirectResponse
    {
        $this->authorize('update', $ticket);
        $data = $this->validateTicket($request, true);
        $ticket->update($data);
        $this->service->log($ticket, 'updated');

        return redirect()->route('maintenance.show', $ticket)->with('status', 'Ticket updated.');
    }

    public function destroy(MaintenanceTicket $ticket): RedirectResponse
    {
        $this->authorize('delete', $ticket);
        $ticket->delete();

        return redirect()->route('maintenance.index')->with('status', 'Ticket deleted.');
    }

    public function assign(Request $request, MaintenanceTicket $ticket): RedirectResponse
    {
        $this->authorize('update', $ticket);
        $data = $request->validate(['assigned_to' => ['required', 'exists:users,id']]);
        $ticket->update(['assigned_to' => $data['assigned_to'], 'status' => $ticket->status === 'open' ? 'in_progress' : $ticket->status]);
        $this->service->log($ticket, 'assigned');

        return back()->with('status', 'Ticket assigned.');
    }

    public function complete(Request $request, MaintenanceTicket $ticket): RedirectResponse
    {
        $this->authorize('update', $ticket);
        $data = $request->validate([
            'parts_cost' => ['nullable', 'numeric', 'min:0'],
            'labour_cost' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
            'restore_room' => ['nullable', 'boolean'],
        ]);
        DB::transaction(function () use ($ticket, $data, $request) {
            $ticket->update([
                'status' => 'completed', 'completed_at' => now(),
                'parts_cost' => $data['parts_cost'] ?? $ticket->parts_cost,
                'labour_cost' => $data['labour_cost'] ?? $ticket->labour_cost,
            ]);
            $this->service->log($ticket, 'completed', $data['note'] ?? null);
            if ($ticket->room && $request->boolean('restore_room', true)) {
                $this->service->restoreRoom($ticket->room);
                $this->service->log($ticket, 'room_restored', "Room {$ticket->room->room_number} returned to service.");
            }
        });

        return back()->with('status', 'Ticket completed.');
    }

    public function markRoomOutOfOrder(MaintenanceTicket $ticket): RedirectResponse
    {
        $this->authorize('update', $ticket);
        abort_unless($ticket->room, 422, 'This ticket has no room attached.');
        $this->service->markRoomOutOfOrder($ticket->room);
        $ticket->update(['room_out_of_order' => true]);
        $this->service->log($ticket, 'room_out_of_order');

        return back()->with('status', "Room {$ticket->room->room_number} is out of order and removed from saleable inventory.");
    }

    private function validateTicket(Request $request, bool $isUpdate = false): array
    {
        return $request->validate([
            'room_id' => ['nullable', 'exists:rooms,id'],
            'maintenance_category_id' => ['nullable', 'exists:maintenance_categories,id'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string'],
            'priority' => ['required', Rule::in(MaintenanceTicket::PRIORITIES)],
            'status' => ['nullable', Rule::in(MaintenanceTicket::STATUSES)],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'parts_cost' => ['nullable', 'numeric', 'min:0'],
            'labour_cost' => ['nullable', 'numeric', 'min:0'],
            $isUpdate ? 'attachments.*' : 'attachments.*' => ['nullable', 'file', 'max:5120'],
            'room_out_of_order' => ['nullable', 'boolean'],
        ]);
    }

    private function storeAttachments(Request $request): array
    {
        $paths = [];
        foreach ($request->file('attachments', []) as $file) {
            // Tenant-aware storage path (§3): never expose raw hotel files publicly.
            $paths[] = $file->store("tenants/{$request->user()->tenant_id}/maintenance", 'local');
        }

        return $paths;
    }

    private function assignableStaff()
    {
        return User::where('tenant_id', auth()->user()->tenant_id)->orderBy('name')->get();
    }
}
