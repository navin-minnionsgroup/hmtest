@extends('layouts.app', ['title' => 'Room '.$task->room?->room_number.' — cleaning'])
@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <div class="flex-1">
            <h2 class="text-xl font-bold">Room {{ $task->room?->room_number }} <span class="badge ml-2 bg-teal-100 text-teal-800">{{ $task->status }}</span></h2>
            <p class="text-sm text-gray-500">{{ $task->room?->roomType?->name }} · {{ str_replace('_', ' ', $task->task_type) }} · room housekeeping status: <strong>{{ $task->room?->housekeeping_status }}</strong></p>
        </div>
        <a href="{{ route('housekeeping.index') }}" class="btn btn-secondary">← Board</a>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card p-5">
            <h3 class="mb-3 font-bold">Workflow</h3>
            <ol class="mb-4 space-y-1.5 text-sm text-gray-500">
                <li class="{{ in_array($task->status, ['assigned','cleaning','cleaned','inspected','ready']) ? 'font-semibold text-teal-700' : '' }}">1 · Supervisor assigns staff</li>
                <li class="{{ in_array($task->status, ['cleaning','cleaned','inspected','ready']) ? 'font-semibold text-teal-700' : '' }}">2 · Staff starts cleaning</li>
                <li class="{{ in_array($task->status, ['cleaned','inspected','ready']) ? 'font-semibold text-teal-700' : '' }}">3 · Staff marks room clean</li>
                <li class="{{ in_array($task->status, ['inspected','ready']) ? 'font-semibold text-teal-700' : '' }}">4 · Supervisor inspects</li>
                <li class="{{ $task->status === 'ready' ? 'font-semibold text-teal-700' : '' }}">5 · Approved → ready to sell</li>
            </ol>
            @if (auth()->user()->can('manage', $task))
                <form method="POST" action="{{ route('housekeeping.assign', $task) }}" class="flex gap-2">
                    @csrf
                    <select name="assigned_to" required class="flex-1"><option value="">Select staff…</option>@foreach ($staff as $member)<option value="{{ $member->id }}" @selected($task->assigned_to === $member->id)>{{ $member->name }}</option>@endforeach</select>
                    <button class="btn btn-secondary btn-sm">Assign</button>
                </form>
            @endif
            <div class="mt-4 flex flex-wrap gap-2">
                @if (auth()->user()->can('update', $task) && in_array($task->status, ['pending', 'assigned']))
                    <form method="POST" action="{{ route('housekeeping.start', $task) }}">@csrf<button class="btn btn-primary btn-sm">Start cleaning</button></form>
                @endif
                @if (auth()->user()->can('update', $task) && in_array($task->status, ['cleaning', 'assigned']))
                    <form method="POST" action="{{ route('housekeeping.cleaned', $task) }}">@csrf<button class="btn btn-primary btn-sm">Mark clean</button></form>
                @endif
                @if (auth()->user()->can('inspect', $task) && $task->status === 'cleaned')
                    <form method="POST" action="{{ route('housekeeping.inspect', $task) }}">@csrf<button class="btn btn-primary btn-sm">Inspect &amp; pass</button></form>
                    <form method="POST" action="{{ route('housekeeping.reject', $task) }}" class="flex gap-1">@csrf<input name="note" placeholder="Rejection note" class="w-36"><button class="btn btn-danger btn-sm">Reject</button></form>
                @endif
                @if (auth()->user()->can('inspect', $task) && $task->status === 'inspected')
                    <form method="POST" action="{{ route('housekeeping.ready', $task) }}">@csrf<button class="btn btn-primary btn-sm">Approve → Ready</button></form>
                @endif
            </div>
            <p class="mt-3 text-xs leading-relaxed text-gray-400">Housekeeping readiness is independent of occupancy/availability: a room can be sellable while still flagged dirty for operations.</p>
        </div>

        <div class="card p-5">
            <h3 class="mb-3 font-bold">Cleaning checklist</h3>
            <ul class="space-y-2">
                @foreach ($task->checklistItems as $item)
                    <li class="flex items-center gap-2 text-sm">
                        @if (auth()->user()->can('update', $task))
                            <form method="POST" action="{{ route('housekeeping.checklist', $task) }}">@csrf<input type="hidden" name="item_id" value="{{ $item->id }}"><button class="grid h-6 w-6 place-items-center rounded border {{ $item->is_checked ? 'bg-teal-700 text-white' : 'border-gray-300' }}">{{ $item->is_checked ? '✓' : '' }}</button></form>
                        @endif
                        <span class="{{ $item->is_checked ? 'text-gray-400 line-through' : '' }}">{{ $item->item }}</span>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="card p-5">
            <h3 class="mb-3 font-bold">Task log</h3>
            <ul class="space-y-2 text-sm">
                @forelse ($task->logs as $log)
                    <li class="border-l-2 border-teal-600 pl-3"><p class="font-medium">{{ str_replace('_', ' ', $log->action) }}</p><p class="text-xs text-gray-500">{{ $log->created_at->format('d M Y, h:i A') }} @if ($log->note) · {{ $log->note }} @endif</p></li>
                @empty
                    <li class="text-gray-500">No log entries.</li>
                @endforelse
            </ul>
            @if ($task->inspected_by)
                <p class="mt-3 text-xs text-gray-400">Inspected by {{ $task->inspector?->name }} at {{ $task->inspected_at?->format('d M Y, h:i A') }}</p>
            @endif
        </div>
    </div>
@endsection
