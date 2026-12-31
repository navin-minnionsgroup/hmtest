@extends('layouts.app', ['title' => 'Staff'])
@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-2">
        <form method="GET" class="flex flex-1 gap-2"><input name="search" value="{{ request('search') }}" placeholder="Search staff…" class="max-w-md"><button class="btn btn-secondary">Search</button></form>
        <a href="{{ route('roles.index') }}" class="btn btn-secondary">Roles &amp; permissions</a>
        <a href="{{ route('staff.create') }}" class="btn btn-primary">+ Add staff</a>
    </div>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="w-full">
            <thead class="bg-gray-50"><tr><th class="table-th">Employee</th><th class="table-th">Roles</th><th class="table-th">Status</th><th class="table-th text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($users as $member)
                <tr>
                    <td class="table-td"><span class="font-semibold">{{ $member->name }}</span><span class="block text-xs text-gray-400">{{ $member->email }}</span></td>
                    <td class="table-td">@forelse ($member->roles as $role)<span class="badge mr-1 bg-teal-100 text-teal-800">{{ $role->name }}</span>@empty<span class="text-gray-400">—</span>@endforelse</td>
                    <td class="table-td"><span class="badge {{ $member->status === 'active' ? 'bg-teal-100 text-teal-800' : 'bg-gray-100 text-gray-600' }}">{{ $member->status }}</span></td>
                    <td class="table-td whitespace-nowrap text-right">
                        <a href="{{ route('staff.edit', $member) }}" class="btn btn-secondary btn-sm">Edit</a>
                        @if ($member->id !== auth()->id())<form method="POST" action="{{ route('staff.destroy', $member) }}" class="inline" onsubmit="return confirm('Delete {{ $member->name }}?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Delete</button></form>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="table-td py-8 text-center text-gray-500">No staff found.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-gray-100 px-4 py-3">{{ $users->links() }}</div>
    </div>
@endsection
