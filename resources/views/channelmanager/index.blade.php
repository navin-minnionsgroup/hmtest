@extends('layouts.app', ['title' => 'Channel Manager — AiOSELL'])
@section('content')
    <div class="mb-5 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Connection</p><p class="mt-2 text-xl font-bold">{{ $connection?->status ?? 'not configured' }}</p><p class="text-xs text-gray-400">Driver: {{ $stats['driver'] }} (mock = no live API calls)</p></div>
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Mappings</p><p class="mt-2 text-xl font-bold">{{ $connection?->mapping_status ?? 'unmapped' }}</p><p class="text-xs text-gray-400">Property: {{ $connection?->external_property_id ?: '—' }}</p></div>
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Incoming events</p><p class="mt-2 text-3xl font-bold">{{ $stats['incoming'] }}</p><p class="text-xs text-gray-400">{{ $stats['failed'] }} failed/conflict</p></div>
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Open conflicts</p><p class="mt-2 text-3xl font-bold">{{ $stats['open_conflicts'] }}</p><p class="text-xs text-gray-400">Last sync: {{ $connection?->last_successful_sync_at?->format('d M Y, h:i A') ?: 'never' }}</p></div>
    </div>

    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <strong>Integration status:</strong> the mock adapter is active. The live AiOSELL HTTP adapter is intentionally unimplemented until the official API documentation and sandbox credentials are supplied — no endpoints or payloads have been invented. Inventory/rate syncs, webhooks, idempotency, reconciliation, and conflict handling all run end-to-end against the mock.
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <div class="card p-5">
            <h3 class="mb-3 font-bold">Connection — {{ $property?->name }}</h3>
            <form method="POST" action="{{ route('channelmanager.connection.save') }}" class="space-y-3">
                @csrf
                <div><label>AiOSELL property ID</label><input name="external_property_id" value="{{ old('external_property_id', $connection?->external_property_id) }}" placeholder="From AiOSELL onboarding (mock: any value, e.g. MOCK-PROP-1)"></div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label>API key (write-only)</label><input name="api_key" type="password" autocomplete="new-password" placeholder="{{ $connection && $connection->credentials() ? 'Stored (encrypted) — leave blank to keep' : '' }}"></div>
                    <div><label>API secret (write-only)</label><input name="api_secret" type="password" autocomplete="new-password" placeholder="{{ $connection && $connection->credentials() ? 'Stored (encrypted)' : '' }}"></div>
                </div>
                <div><label>Webhook secret (optional, assumed HMAC scheme)</label><input name="webhook_secret" type="password" autocomplete="new-password"></div>
                <label class="flex items-center gap-2 text-sm normal-case tracking-normal text-gray-800"><input type="checkbox" name="enabled" value="1" class="w-auto" @checked($connection?->setting('enabled'))> Connection enabled</label>
                <label class="flex items-center gap-2 text-sm normal-case tracking-normal text-gray-800"><input type="checkbox" name="auto_sync_inventory" value="1" class="w-auto" @checked($connection?->setting('auto_sync_inventory'))> Auto-sync inventory after reservation changes</label>
                <label class="flex items-center gap-2 text-sm normal-case tracking-normal text-gray-800"><input type="checkbox" name="auto_sync_rates" value="1" class="w-auto" @checked($connection?->setting('auto_sync_rates'))> Auto-sync rates after reservation changes</label>
                <div class="flex flex-wrap gap-2"><button class="btn btn-primary btn-sm">Save connection</button></div>
            </form>
            @if ($connection)
                <div class="mt-3 flex flex-wrap gap-2 border-t border-gray-100 pt-3">
                    <form method="POST" action="{{ route('channelmanager.test') }}">@csrf<button class="btn btn-secondary btn-sm">Test connection</button></form>
                    <form method="POST" action="{{ route('channelmanager.sync-inventory') }}">@csrf<button class="btn btn-secondary btn-sm">Sync inventory now</button></form>
                    <form method="POST" action="{{ route('channelmanager.sync-rates') }}">@csrf<button class="btn btn-secondary btn-sm">Sync rates now</button></form>
                    <form method="POST" action="{{ route('channelmanager.reconcile') }}">@csrf<button class="btn btn-secondary btn-sm">Reconcile reservations</button></form>
                    <a href="{{ route('channelmanager.mappings') }}" class="btn btn-primary btn-sm">Room / rate mappings</a>
                </div>
                @if ($connection->last_error)<p class="mt-2 text-sm text-red-600">Last error: {{ $connection->last_error }}</p>@endif
                <p class="mt-2 text-xs text-gray-400">Last inventory sync: {{ $connection->last_inventory_sync_at?->format('d M Y, h:i A') ?: 'never' }} · Last rate sync: {{ $connection->last_rate_sync_at?->format('d M Y, h:i A') ?: 'never' }}</p>
            @endif
        </div>

        <div class="card p-5">
            <h3 class="mb-3 font-bold">Sync history</h3>
            <ul class="space-y-2 text-sm">
                @forelse ($syncLogs as $log)
                    <li class="rounded-lg bg-gray-50 px-3 py-2"><span class="font-medium">{{ str_replace('_', ' ', $log->sync_type) }}</span> · <span class="{{ $log->status === 'success' ? 'text-teal-700' : 'text-red-600' }}">{{ $log->status }}</span> · {{ $log->records_count }} record(s)<span class="block text-xs text-gray-400">{{ $log->started_at?->format('d M Y, h:i A') }} @if ($log->error_message)· {{ $log->error_message }} @endif</span></li>
                @empty
                    <li class="text-gray-500">No syncs yet. Save a connection, map rooms, then sync.</li>
                @endforelse
            </ul>
        </div>
    </div>

    @if ($conflicts->isNotEmpty())
        <div class="card mt-4 p-5">
            <h3 class="mb-3 font-bold">Conflicts needing attention ({{ $conflicts->count() }})</h3>
            <ul class="space-y-3">
                @foreach ($conflicts as $conflict)
                    <li class="rounded-xl border border-red-100 bg-red-50/50 p-3 text-sm">
                        <p><span class="badge bg-red-100 text-red-700">{{ str_replace('_', ' ', $conflict->conflict_type) }}</span> {{ $conflict->description }}</p>
                        <form method="POST" action="{{ route('channelmanager.conflicts.resolve', $conflict) }}" class="mt-2 flex flex-wrap gap-1.5">
                            @csrf<input name="resolution_note" required placeholder="Resolution note (e.g. mapped room type X)" class="flex-1">
                            <select name="action" class="w-36"><option value="resolved">Resolved</option><option value="ignored">Ignored</option></select>
                            <button class="btn btn-primary btn-sm">Resolve</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card mt-4 overflow-hidden">
        <div class="border-b border-gray-100 px-5 py-3 font-bold">Recent reservation events</div>
        <div class="overflow-x-auto"><table class="w-full">
            <thead class="bg-gray-50"><tr><th class="table-th">Event</th><th class="table-th">Booking</th><th class="table-th">Status</th><th class="table-th">Error</th><th class="table-th text-right">Retry</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($events as $event)
                <tr>
                    <td class="table-td">{{ str_replace('_', ' ', $event->event_type ?? '—') }}<span class="block text-xs text-gray-400">{{ $event->direction }} · {{ $event->created_at->format('d M, h:i A') }}</span></td>
                    <td class="table-td">{{ $event->external_booking_id ?: '—' }}</td>
                    <td class="table-td"><span class="badge {{ $event->status === 'processed' ? 'bg-teal-100 text-teal-800' : ($event->status === 'conflict' || $event->status === 'failed' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-600') }}">{{ $event->status }}</span></td>
                    <td class="table-td max-w-[280px] truncate">{{ $event->error_message }}</td>
                    <td class="table-td text-right">
                        @if (in_array($event->status, ['failed', 'conflict']))
                            <form method="POST" action="{{ route('channelmanager.events.retry', $event) }}">@csrf<button class="btn btn-secondary btn-sm">Retry</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="table-td py-8 text-center text-gray-500">No events yet. Webhook: <code>POST /webhooks/aiosell</code></td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
@endsection
