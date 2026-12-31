<?php

namespace App\Modules\Integrations\AiOSELL\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\TenantContext;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLConnection;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLConflict;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLEventLog;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLMapping;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLSyncLog;
use App\Modules\Integrations\AiOSELL\Services\AiOSELLConnectionService;
use App\Modules\Integrations\AiOSELL\Services\AiOSELLConflictService;
use App\Modules\Integrations\AiOSELL\Services\AiOSELLInventoryService;
use App\Modules\Integrations\AiOSELL\Services\AiOSELLReconciliationService;
use App\Modules\Integrations\AiOSELL\Services\AiOSELLReservationService;
use App\Modules\Properties\Models\HotelProperty;
use App\Modules\Rates\Models\RatePlan;
use App\Modules\Rooms\Models\RoomType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChannelManagerController extends Controller
{
    public function __construct(
        private AiOSELLConnectionService $connections,
        private AiOSELLInventoryService $inventory,
        private AiOSELLReconciliationService $reconciliation,
        private AiOSELLReservationService $reservations,
        private AiOSELLConflictService $conflicts,
    ) {}

    public function index(): View
    {
        $this->authorizeChannelManager();
        $propertyId = TenantContext::$propertyId;
        $connection = AiOSELLConnection::withoutGlobalScopes()->where('property_id', $propertyId)->first();
        $property = HotelProperty::withoutGlobalScopes()->find($propertyId);
        $events = AiOSELLEventLog::withoutGlobalScopes()->where('property_id', $propertyId)->latest()->take(15)->get();
        $syncLogs = $connection ? AiOSELLSyncLog::withoutGlobalScopes()->where('connection_id', $connection->id)->latest()->take(10)->get() : collect();
        $conflicts = AiOSELLConflict::withoutGlobalScopes()->where('property_id', $propertyId)->where('status', 'open')->latest()->get();
        $stats = [
            'incoming' => AiOSELLEventLog::withoutGlobalScopes()->where('property_id', $propertyId)->where('direction', 'inbound')->count(),
            'failed' => AiOSELLEventLog::withoutGlobalScopes()->where('property_id', $propertyId)->whereIn('status', ['failed', 'conflict'])->count(),
            'open_conflicts' => $conflicts->count(),
            'driver' => config('aiosell.driver'),
        ];

        return view('channelmanager.index', compact('connection', 'property', 'events', 'syncLogs', 'conflicts', 'stats'));
    }

    public function saveConnection(Request $request): RedirectResponse
    {
        $this->authorizeChannelManager();
        $data = $request->validate([
            'external_property_id' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:not_configured,pending,connected,error,suspended'],
            'api_key' => ['nullable', 'string', 'max:255'],
            'api_secret' => ['nullable', 'string', 'max:255'],
            'webhook_secret' => ['nullable', 'string', 'max:255'],
            'enabled' => ['nullable', 'boolean'],
            'auto_sync_inventory' => ['nullable', 'boolean'],
            'auto_sync_rates' => ['nullable', 'boolean'],
        ]);
        $property = HotelProperty::withoutGlobalScopes()->findOrFail(TenantContext::$propertyId);
        $credentials = array_filter([
            'api_key' => $data['api_key'] ?? null,
            'api_secret' => $data['api_secret'] ?? null,
            'webhook_secret' => $data['webhook_secret'] ?? null,
        ]);

        $this->connections->saveForProperty($property, $data, $credentials ?: null);

        return back()->with('status', 'AiOSELL connection saved (credentials encrypted at rest).');
    }

    public function testConnection(): RedirectResponse
    {
        $this->authorizeChannelManager();
        $connection = $this->connectionOrFail();
        $result = $this->connections->testConnection($connection);

        return back()->with('status', $result['message']);
    }

    public function mappings(): View
    {
        $this->authorizeChannelManager();
        $connection = AiOSELLConnection::withoutGlobalScopes()->where('property_id', TenantContext::$propertyId)->first();
        if ($connection) {
            $this->connections->refreshMappingStubs($connection);
        }
        $roomTypes = RoomType::where('is_active', true)->orderBy('name')->get();
        $ratePlans = RatePlan::where('is_active', true)->orderBy('name')->get();
        $mappings = AiOSELLMapping::withoutGlobalScopes()->where('property_id', TenantContext::$propertyId)->get()
            ->keyBy(fn ($m) => $m->entity_type.'_'.$m->internal_id);

        return view('channelmanager.mappings', compact('connection', 'roomTypes', 'ratePlans', 'mappings'));
    }

    public function saveMapping(Request $request): RedirectResponse
    {
        $this->authorizeChannelManager();
        $data = $request->validate([
            'entity_type' => ['required', 'in:room_type,rate_plan'],
            'internal_id' => ['required', 'integer'],
            'external_id' => ['nullable', 'string', 'max:120'],
        ]);
        $connection = $this->connectionOrFail();
        $this->connections->setMapping($connection, $data['entity_type'], (int) $data['internal_id'], $data['external_id'] ?? null);

        return back()->with('status', 'Mapping saved.');
    }

    public function syncInventory(): RedirectResponse
    {
        $this->authorizeChannelManager();
        $log = $this->inventory->syncInventory($this->connectionOrFail());

        return back()->with('status', "Inventory sync {$log->status}: {$log->records_count} record(s). ".($log->error_message ?? ''));
    }

    public function syncRates(): RedirectResponse
    {
        $this->authorizeChannelManager();
        $log = $this->inventory->syncRates($this->connectionOrFail());

        return back()->with('status', "Rate sync {$log->status}: {$log->records_count} record(s). ".($log->error_message ?? ''));
    }

    public function reconcile(): RedirectResponse
    {
        $this->authorizeChannelManager();
        $log = $this->reconciliation->reconcile($this->connectionOrFail());
        $details = $log->details ?? [];

        return back()->with('status', "Reconciliation {$log->status}: created ".($details['created'] ?? 0).', skipped existing '.($details['skipped_existing'] ?? 0).', conflicts '.($details['conflicts'] ?? 0).'.');
    }

    public function retryEvent(AiOSELLEventLog $event): RedirectResponse
    {
        $this->authorizeChannelManager();
        abort_unless($event->property_id === TenantContext::$propertyId, 404);
        $event->update(['status' => 'received', 'error_message' => null]);
        $processed = $this->reservations->process($event);

        return back()->with('status', "Event retry finished with status: {$processed->status}.");
    }

    public function resolveConflict(Request $request, AiOSELLConflict $conflict): RedirectResponse
    {
        $this->authorizeChannelManager();
        abort_unless($conflict->property_id === TenantContext::$propertyId, 404);
        $data = $request->validate([
            'resolution_note' => ['required', 'string', 'max:1000'],
            'action' => ['nullable', 'in:resolved,ignored'],
        ]);
        $this->conflicts->resolve($conflict, $data['resolution_note'], auth()->id(), $data['action'] ?? 'resolved');

        return back()->with('status', 'Conflict resolved.');
    }

    private function connectionOrFail(): AiOSELLConnection
    {
        return AiOSELLConnection::withoutGlobalScopes()->where('property_id', TenantContext::$propertyId)->firstOrFail();
    }

    private function authorizeChannelManager(): void
    {
        abort_unless(auth()->user()->hasPermission('channelmanager.manage'), 403);
    }
}
