@extends('layouts.app', ['title' => $ticket->title])
@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <div class="flex-1">
            <h2 class="text-xl font-bold">{{ $ticket->title }}</h2>
            <p class="text-sm text-gray-500">{{ $ticket->status }} · {{ $ticket->priority }} priority · reported {{ $ticket->reported_at?->format('d M Y, h:i A') }} by {{ $ticket->reporter?->name }}</p>
        </div>
        @if (auth()->user()->can('update', $ticket))<a href="{{ route('maintenance.edit', $ticket) }}" class="btn btn-secondary">Edit</a>@endif
        <a href="{{ route('maintenance.index') }}" class="btn btn-secondary">← All tickets</a>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card p-5">
            <h3 class="mb-3 font-bold">Details</h3>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-gray-400">Room</dt><dd>{{ $ticket->room ? 'Room '.$ticket->room->room_number.' ('.$ticket->room->occupancy_status.')' : 'General' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">Category</dt><dd>{{ $ticket->category?->name ?: '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">Assigned to</dt><dd>{{ $ticket->assignee?->name ?: 'Unassigned' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">Parts cost</dt><dd>₹{{ number_format((float) $ticket->parts_cost, 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">Labour cost</dt><dd>₹{{ number_format((float) $ticket->labour_cost, 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">Completed</dt><dd>{{ $ticket->completed_at?->format('d M Y, h:i A') ?: '—' }}</dd></div>
                <div><dt class="text-gray-400">Description</dt><dd class="mt-1">{{ $ticket->description }}</dd></div>
            </dl>
            @if ($ticket->attachments)
                <p class="mt-3 border-t border-gray-100 pt-3 text-xs text-gray-400">{{ count($ticket->attachments) }} attachment(s) stored securely (tenant-scoped storage).<br>{{ implode(', ', $ticket->attachments) }}</p>
            @endif
        </div>

        <div class="card p-5">
            <h3 class="mb-3 font-bold">Actions</h3>
            @if (auth()->user()->can('update', $ticket))
                <form method="POST" action="{{ route('maintenance.assign', $ticket) }}" class="mb-3 flex gap-2">
                    @csrf<select name="assigned_to" required class="flex-1"><option value="">Select technician…</option>@foreach ($staff as $member)<option value="{{ $member->id }}" @selected($ticket->assigned_to === $member->id)>{{ $member->name }}</option>@endforeach</select>
                    <button class="btn btn-secondary btn-sm">Assign</button>
                </form>
                @if ($ticket->room && $ticket->room->occupancy_status !== 'out_of_order')
                    <form method="POST" action="{{ route('maintenance.out-of-order', $ticket) }}" class="mb-3" onsubmit="return confirm('Take room {{ $ticket->room->room_number }} out of order? It will be removed from saleable inventory.')">
                        @csrf<button class="btn btn-danger btn-sm w-full">Take room out of order</button>
                    </form>
                @endif
                @if ($ticket->status !== 'completed')
                    <form method="POST" action="{{ route('maintenance.complete', $ticket) }}" class="space-y-2 rounded-xl border border-gray-100 p-3">
                        @csrf
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Complete ticket</p>
                        <input type="number" step="0.01" min="0" name="parts_cost" value="{{ $ticket->parts_cost }}" placeholder="Parts cost ₹">
                        <input type="number" step="0.01" min="0" name="labour_cost" value="{{ $ticket->labour_cost }}" placeholder="Labour cost ₹">
                        <input name="note" placeholder="Completion note">
                        <label class="flex items-center gap-2 text-sm normal-case tracking-normal text-gray-800"><input type="checkbox" name="restore_room" value="1" checked class="w-auto"> Return room to service</label>
                        <button class="btn btn-primary btn-sm w-full">Complete &amp; restore room</button>
                    </form>
                @endif
            @else
                <p class="text-sm text-gray-500">Your role cannot update tickets.</p>
            @endif
            @if (auth()->user()->can('delete', $ticket))
                <form method="POST" action="{{ route('maintenance.destroy', $ticket) }}" class="mt-3" onsubmit="return confirm('Delete this ticket?')">@csrf @method('DELETE')<button class="btn btn-secondary btn-sm w-full">Delete ticket</button></form>
            @endif
        </div>

        <div class="card p-5">
            <h3 class="mb-3 font-bold">History</h3>
            <ul class="space-y-2 text-sm">
                @forelse ($ticket->logs as $log)
                    <li class="border-l-2 border-teal-600 pl-3"><p class="font-medium">{{ str_replace('_', ' ', $log->action) }}</p><p class="text-xs text-gray-500">{{ $log->created_at->format('d M Y, h:i A') }} @if ($log->note) · {{ $log->note }} @endif</p></li>
                @empty
                    <li class="text-gray-500">No history.</li>
                @endforelse
            </ul>
        </div>
    </div>
@endsection
