@extends('layouts.app', ['title' => $guest->full_name])
@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <div class="flex-1">
            <h2 class="text-xl font-bold">{{ $guest->full_name }}
                @if ($guest->is_blacklisted)<span class="badge ml-2 bg-red-100 text-red-700">Restricted guest</span>@endif
                @if ($reservations->count() >= 2)<span class="badge ml-1 bg-amber-100 text-amber-800">Repeat guest</span>@endif
            </h2>
            <p class="text-sm text-gray-500">{{ ucfirst($guest->guest_type) }} · {{ $guest->mobile }} · {{ $guest->email }} · {{ $guest->city }}</p>
        </div>
        @if (auth()->user()->can('update', $guest))<a href="{{ route('guests.edit', $guest) }}" class="btn btn-secondary">Edit profile</a>@endif
        <a href="{{ route('guests.index') }}" class="btn btn-secondary">← All guests</a>
    </div>

    @if ($guest->is_blacklisted)
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><strong>Restricted:</strong> {{ $guest->blacklist_reason ?: 'No reason recorded.' }}</div>
    @endif

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Stays</p><p class="mt-2 text-3xl font-bold">{{ $reservations->count() }}</p></div>
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Completed nights</p><p class="mt-2 text-3xl font-bold">{{ $lifetimeNights }}</p></div>
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Total paid</p><p class="mt-2 text-3xl font-bold">₹{{ number_format($totalSpent, 0) }}</p></div>
        <div class="card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Payments</p><p class="mt-2 text-3xl font-bold">{{ $payments->count() }}</p></div>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <div class="card p-5">
            <h3 class="mb-3 font-bold">Profile</h3>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-gray-400">Address</dt><dd class="text-right">{{ $guest->address_line1 }}<br>{{ $guest->city }}, {{ $guest->state }}, {{ $guest->country }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">Nationality</dt><dd>{{ $guest->nationality ?: '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-400">Corporate</dt><dd>{{ $guest->corporate_affiliation ?: '—' }}</dd></div>
                <div><dt class="text-gray-400">Preferences</dt><dd class="mt-1 rounded-lg bg-gray-50 p-2">{{ $guest->preferences ?: '—' }}</dd></div>
                <div><dt class="text-gray-400">Notes</dt><dd class="mt-1 rounded-lg bg-gray-50 p-2">{{ $guest->notes ?: '—' }}</dd></div>
            </dl>
            @if (auth()->user()->can('blacklist', $guest))
                <form method="POST" action="{{ route('guests.blacklist', $guest) }}" class="mt-4 space-y-2 border-t border-gray-100 pt-4" onsubmit="return confirm('Change this guest restriction status? This is audit-logged.')">
                    @csrf
                    <input name="reason" placeholder="Reason (required for restriction)" class="w-full">
                    <button class="btn {{ $guest->is_blacklisted ? 'btn-primary' : 'btn-danger' }} btn-sm w-full">{{ $guest->is_blacklisted ? 'Remove restriction' : 'Mark as restricted / blacklisted' }}</button>
                </form>
            @endif
            @if (auth()->user()->can('delete', $guest))
                <form method="POST" action="{{ route('guests.destroy', $guest) }}" class="mt-2" onsubmit="return confirm('Delete this guest profile?')">@csrf @method('DELETE')<button class="btn btn-secondary btn-sm w-full">Delete profile</button></form>
            @endif
        </div>

        <div class="card p-5 lg:col-span-2">
            <h3 class="mb-3 font-bold">Booking &amp; payment history</h3>
            <div class="overflow-x-auto"><table class="w-full">
                <thead><tr><th class="table-th">Reservation</th><th class="table-th">Dates</th><th class="table-th">Source</th><th class="table-th">Status</th><th class="table-th">Total</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                @forelse ($reservations as $r)
                    <tr><td class="table-td"><a class="font-semibold text-teal-700" href="{{ route('reservations.show', $r) }}">{{ $r->reservation_number }}</a></td>
                        <td class="table-td">{{ $r->arrival_date->format('d M Y') }} → {{ $r->departure_date->format('d M') }}</td>
                        <td class="table-td">{{ \App\Modules\Reservations\Models\Reservation::SOURCES[$r->source] ?? $r->source }}</td>
                        <td class="table-td">{{ str_replace('_', ' ', $r->booking_status) }}</td>
                        <td class="table-td">₹{{ number_format((float) $r->total_amount, 2) }}</td></tr>
                @empty
                    <tr><td colspan="5" class="table-td text-gray-500">No bookings yet.</td></tr>
                @endforelse
                </tbody>
            </table></div>
            @if ($payments->isNotEmpty())
                <h4 class="mb-2 mt-5 text-sm font-bold">Payments</h4>
                <ul class="space-y-1 text-sm text-gray-600">
                    @foreach ($payments as $p)<li>{{ $p->payment_number }} · {{ $p->payment_method }} · ₹{{ number_format((float) $p->amount, 2) }} · {{ $p->created_at->format('d M Y') }} <span class="text-gray-400">({{ $p->status }})</span></li>@endforeach
                </ul>
            @endif
        </div>
    </div>

    <div class="card mt-4 p-5">
        <h3 class="mb-3 font-bold">Communication history</h3>
        <form method="POST" action="{{ route('guests.communications.store', $guest) }}" class="mb-4 grid gap-2 rounded-xl border border-gray-100 p-3 sm:grid-cols-4">
            @csrf
            <select name="channel">@foreach (['call' => 'Call', 'email' => 'Email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'note' => 'Note'] as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
            <select name="direction"><option value="outbound">Outbound</option><option value="inbound">Inbound</option></select>
            <input name="subject" placeholder="Subject (optional)">
            <input name="message" required placeholder="Message / summary…" class="sm:col-span-2">
            <button class="btn btn-primary btn-sm">Log communication</button>
            <p class="text-xs text-gray-400 sm:col-span-3">Logged manual communications. Automated WhatsApp/SMS sending arrives in Phase 6 via a provider abstraction.</p>
        </form>
        <ul class="space-y-2 text-sm">
            @forelse ($guest->communications as $c)
                <li class="rounded-lg bg-gray-50 px-3 py-2"><span class="badge bg-teal-100 text-teal-800">{{ $c->channel }}</span> <span class="text-gray-400">{{ $c->direction }}</span> {{ $c->subject ? '· '.$c->subject : '' }} — {{ $c->message }}<span class="block text-xs text-gray-400">{{ $c->created_at->format('d M Y, h:i A') }}</span></li>
            @empty
                <li class="text-gray-500">No communications logged yet.</li>
            @endforelse
        </ul>
    </div>
@endsection
