@extends('layouts.app', ['title' => 'Maintenance'])
@section('content')
    @php $priorityColors = ['low' => 'bg-gray-100 text-gray-600', 'medium' => 'bg-amber-100 text-amber-800', 'high' => 'bg-orange-100 text-orange-800', 'critical' => 'bg-red-100 text-red-700']; @endphp
    <div class="mb-5 flex flex-wrap items-center gap-2">
        <form method="GET" class="flex flex-wrap flex-1 gap-2">
            <select name="status" class="max-w-[180px]"><option value="">All statuses</option>@foreach (\App\Modules\Maintenance\Models\MaintenanceTicket::STATUSES as $s)<option @selected(request('status') === $s)>{{ str_replace('_', ' ', $s) }}</option>@endforeach</select>
            <select name="priority" class="max-w-[180px]"><option value="">All priorities</option>@foreach (\App\Modules\Maintenance\Models\MaintenanceTicket::PRIORITIES as $p)<option @selected(request('priority') === $p)>{{ $p }}</option>@endforeach</select>
            <button class="btn btn-secondary">Filter</button>
        </form>
        @if (auth()->user()->can('create', \App\Modules\Maintenance\Models\MaintenanceTicket::class))<a href="{{ route('maintenance.create') }}" class="btn btn-primary">+ New ticket</a>@endif
    </div>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="w-full">
            <thead class="bg-gray-50"><tr><th class="table-th">Ticket</th><th class="table-th">Room / category</th><th class="table-th">Priority</th><th class="table-th">Status</th><th class="table-th">Assigned</th><th class="table-th">Reported</th><th class="table-th text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($tickets as $ticket)
                <tr>
                    <td class="table-td"><a class="font-semibold text-teal-700" href="{{ route('maintenance.show', $ticket) }}">{{ $ticket->title }}</a>@if ($ticket->room_out_of_order)<span class="badge ml-1 bg-red-100 text-red-700">Room OOO</span>@endif</td>
                    <td class="table-td">{{ $ticket->room ? 'Room '.$ticket->room->room_number : 'General' }}<span class="block text-xs text-gray-400">{{ $ticket->category?->name }}</span></td>
                    <td class="table-td"><span class="badge {{ $priorityColors[$ticket->priority] ?? 'bg-gray-100' }}">{{ $ticket->priority }}</span></td>
                    <td class="table-td">{{ str_replace('_', ' ', $ticket->status) }}</td>
                    <td class="table-td">{{ $ticket->assignee?->name ?? '—' }}</td>
                    <td class="table-td">{{ $ticket->reported_at->format('d M, h:i A') }}</td>
                    <td class="table-td whitespace-nowrap text-right"><a href="{{ route('maintenance.show', $ticket) }}" class="btn btn-secondary btn-sm">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="table-td py-8 text-center text-gray-500">No maintenance tickets. <a class="font-semibold text-teal-700" href="{{ route('maintenance.create') }}">Report an issue</a>.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-gray-100 px-4 py-3">{{ $tickets->links() }}</div>
    </div>
@endsection
