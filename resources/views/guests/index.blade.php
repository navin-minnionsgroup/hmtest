@extends('layouts.app', ['title' => 'Guests'])
@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-2">
        <form method="GET" class="flex flex-wrap flex-1 gap-2">
            <input name="search" value="{{ request('search') }}" placeholder="Name, mobile or email…" class="max-w-[240px]">
            <select name="type" class="max-w-[170px]"><option value="">All types</option>
                @foreach (['individual' => 'Individual', 'corporate' => 'Corporate', 'agent' => 'Travel agent'] as $v => $l)<option value="{{ $v }}" @selected(request('type') === $v)>{{ $l }}</option>@endforeach</select>
            <label class="flex items-center gap-1.5 text-sm normal-case tracking-normal text-gray-700"><input type="checkbox" name="repeat" value="1" class="w-auto" @checked(request()->boolean('repeat'))> Repeat guests</label>
            <label class="flex items-center gap-1.5 text-sm normal-case tracking-normal text-gray-700"><input type="checkbox" name="blacklisted" value="1" class="w-auto" @checked(request()->boolean('blacklisted'))> Restricted only</label>
            <button class="btn btn-secondary">Filter</button>
        </form>
        @if (auth()->user()->hasPermission('guests.manage'))<a href="{{ route('guests.create') }}" class="btn btn-primary">+ Add guest</a>@endif
    </div>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="w-full">
            <thead class="bg-gray-50"><tr><th class="table-th">Guest</th><th class="table-th">Contact</th><th class="table-th">Type</th><th class="table-th">Stays</th><th class="table-th">Preferences</th><th class="table-th text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($guests as $guest)
                <tr>
                    <td class="table-td"><a class="font-semibold text-teal-700" href="{{ route('guests.show', $guest) }}">{{ $guest->full_name }}</a>
                        @if ($guest->is_blacklisted)<span class="badge ml-1 bg-red-100 text-red-700">Restricted</span>@endif
                        @if ($guest->reservations_count >= 2)<span class="badge ml-1 bg-amber-100 text-amber-800">Repeat</span>@endif</td>
                    <td class="table-td">{{ $guest->mobile }}<span class="block text-xs text-gray-400">{{ $guest->email }}</span></td>
                    <td class="table-td">{{ ucfirst($guest->guest_type) }}@if ($guest->corporate_affiliation)<span class="block text-xs text-gray-400">{{ $guest->corporate_affiliation }}</span>@endif</td>
                    <td class="table-td">{{ $guest->reservations_count }}</td>
                    <td class="table-td max-w-[260px] truncate">{{ $guest->preferences ?: '—' }}</td>
                    <td class="table-td whitespace-nowrap text-right"><a href="{{ route('guests.show', $guest) }}" class="btn btn-secondary btn-sm">Profile</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="table-td py-8 text-center text-gray-500">No guests found. Guests are also created automatically from reservations.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-gray-100 px-4 py-3">{{ $guests->links() }}</div>
    </div>
@endsection
