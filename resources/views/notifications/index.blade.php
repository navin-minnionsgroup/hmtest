@extends('layouts.app', ['title' => 'Notifications'])
@section('content')
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <form method="GET" class="flex flex-1 gap-2">
            <select name="channel" class="max-w-[170px]"><option value="">All channels</option>@foreach (['email', 'sms', 'whatsapp'] as $c)<option @selected(request('channel') === $c)>{{ $c }}</option>@endforeach</select>
            <select name="status" class="max-w-[170px]"><option value="">All statuses</option>@foreach (['sent', 'failed', 'skipped'] as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select>
            <input name="template" value="{{ request('template') }}" placeholder="Template key…" class="max-w-[220px]">
            <button class="btn btn-secondary">Filter</button>
        </form>
        <form method="POST" action="{{ route('notifications.reminders') }}">@csrf<button class="btn btn-primary btn-sm">Send arrival + payment reminders now</button></form>
    </div>
    <p class="mb-4 text-sm text-gray-500">Booking, payment, check-in/out, reminder, and feedback messages are logged here with delivery status. SMS/WhatsApp currently use the log driver (swap in a provider in `Modules/Notifications/Services/Channels`).</p>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="w-full">
            <thead class="bg-gray-50"><tr><th class="table-th">When</th><th class="table-th">Channel</th><th class="table-th">Template</th><th class="table-th">Recipient</th><th class="table-th">Guest</th><th class="table-th">Status</th><th class="table-th">Message</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($logs as $log)
                <tr>
                    <td class="table-td whitespace-nowrap">{{ $log->created_at->format('d M, h:i A') }}</td>
                    <td class="table-td"><span class="badge bg-teal-100 text-teal-800">{{ $log->channel }}</span></td>
                    <td class="table-td">{{ str_replace('_', ' ', $log->template) }}</td>
                    <td class="table-td">{{ $log->recipient }}</td>
                    <td class="table-td">{{ $log->guest?->full_name }}</td>
                    <td class="table-td"><span class="badge {{ $log->status === 'sent' ? 'bg-teal-100 text-teal-800' : ($log->status === 'failed' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800') }}">{{ $log->status }}</span><span class="block text-xs text-gray-400">{{ $log->provider }} @if ($log->error_message)· {{ $log->error_message }}@endif</span></td>
                    <td class="table-td max-w-[320px] truncate" title="{{ $log->body }}">{{ $log->subject ?? '' }}{{ $log->subject ? ' — ' : '' }}{{ \Illuminate\Support\Str::limit($log->body, 90) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="table-td py-8 text-center text-gray-500">No notifications logged yet. They are sent automatically on booking/payment events.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-gray-100 px-4 py-3">{{ $logs->links() }}</div>
    </div>
@endsection
