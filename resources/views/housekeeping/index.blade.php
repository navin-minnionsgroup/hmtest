@extends('layouts.app', ['title' => 'Housekeeping'])
@section('content')
    <div class="mb-5 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pending (dirty rooms)</p><p class="mt-2 text-3xl font-bold">{{ $stats['pending'] }}</p></div>
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Cleaning now</p><p class="mt-2 text-3xl font-bold">{{ $stats['cleaning'] }}</p></div>
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Awaiting inspection</p><p class="mt-2 text-3xl font-bold">{{ $stats['awaiting_inspection'] }}</p></div>
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Ready today</p><p class="mt-2 text-3xl font-bold">{{ $stats['ready_today'] }}</p></div>
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <form method="GET" class="flex flex-wrap flex-1 gap-2">
            <select name="status" class="max-w-[200px]"><option value="">All statuses</option>
                @foreach (\App\Modules\Housekeeping\Models\HousekeepingTask::STATUSES as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select>
            <select name="assigned_to" class="max-w-[200px]"><option value="">All staff</option>
                @foreach ($staff as $member)<option value="{{ $member->id }}" @selected(request('assigned_to') == $member->id)>{{ $member->name }}</option>@endforeach</select>
            <button class="btn btn-secondary">Filter</button>
        </form>
        <a href="{{ route('housekeeping.lostfound') }}" class="btn btn-secondary">Lost &amp; found</a>
        <a href="{{ route('housekeeping.linen') }}" class="btn btn-secondary">Linen inventory</a>
        @if (auth()->user()->can('manage', \App\Modules\Housekeeping\Models\HousekeepingTask::class))
            <details class="relative">
                <summary class="btn btn-primary cursor-pointer list-none">+ New task</summary>
                <form method="POST" action="{{ route('housekeeping.tasks.store') }}" class="absolute right-0 z-30 mt-2 w-72 space-y-2 rounded-xl border border-gray-200 bg-white p-4 shadow-xl">
                    @csrf
                    <div><label>Room</label><select name="room_id" required>@foreach (\App\Modules\Rooms\Models\Room::orderBy('room_number')->get() as $room)<option value="{{ $room->id }}">{{ $room->room_number }} · {{ $room->housekeeping_status }}</option>@endforeach</select></div>
                    <div><label>Task type</label><select name="task_type"><option value="deep_clean">Deep clean</option><option value="stayover">Stayover</option><option value="checkout_cleaning">Checkout cleaning</option><option value="inspection">Inspection</option></select></div>
                    <div><label>Priority</label><select name="priority"><option>normal</option><option>high</option><option>low</option></select></div>
                    <button class="btn btn-primary w-full">Create task</button>
                </form>
            </details>
        @endif
    </div>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($tasks as $task)
            <div class="card p-4">
                <div class="flex items-start justify-between">
                    <p class="text-lg font-bold">Room {{ $task->room?->room_number }}</p>
                    <span class="badge {{ $task->status === 'ready' ? 'bg-teal-100 text-teal-800' : ($task->status === 'cleaned' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800') }}">{{ $task->status }}</span>
                </div>
                <p class="mt-1 text-xs text-gray-500">{{ $task->room?->roomType?->name }} · {{ str_replace('_', ' ', $task->task_type) }} · {{ $task->priority }}</p>
                <p class="mt-1 text-xs text-gray-500">Assigned: {{ $task->assignee?->name ?? '— unassigned —' }}</p>
                <p class="mt-1 text-xs text-gray-400">Checklist: {{ $task->checklistItems->where('is_checked', true)->count() }}/{{ $task->checklistItems->count() }} done</p>
                <a href="{{ route('housekeeping.show', $task) }}" class="btn btn-primary btn-sm mt-3 w-full">Open task</a>
            </div>
        @empty
            <p class="card col-span-full p-8 text-center text-sm text-gray-500">No housekeeping tasks. Tasks are created automatically when a guest checks out.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $tasks->links() }}</div>
@endsection
