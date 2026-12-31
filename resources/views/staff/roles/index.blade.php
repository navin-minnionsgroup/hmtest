@extends('layouts.app', ['title' => 'Roles & permissions'])
@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-2">
        <p class="flex-1 text-sm text-gray-500">System roles ship with Hotel OS. Hotel owners can create custom roles with any permission combination.</p>
        <a href="{{ route('roles.create') }}" class="btn btn-primary">+ New custom role</a>
    </div>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($roles as $role)
            <div class="card p-5">
                <div class="flex items-start justify-between">
                    <div><p class="font-bold">{{ $role->name }}</p><p class="text-xs text-gray-400">{{ $role->slug }}</p></div>
                    <span class="badge {{ $role->is_system ? 'bg-gray-100 text-gray-600' : 'bg-teal-100 text-teal-800' }}">{{ $role->is_system ? 'System' : 'Custom' }}</span>
                </div>
                <p class="mt-2 line-clamp-2 text-sm text-gray-500">{{ $role->description ?: '—' }}</p>
                <p class="mt-3 text-xs font-semibold uppercase tracking-wide text-gray-400">{{ $role->permissions->count() }} permissions</p>
                <p class="mt-1 text-xs leading-relaxed text-gray-500">{{ $role->permissions->pluck('slug')->implode(', ') ?: 'None' }}</p>
                @if (! $role->is_system && $role->tenant_id === auth()->user()->tenant_id)
                    <a href="{{ route('roles.edit', $role) }}" class="btn btn-secondary btn-sm mt-4">Edit role</a>
                @endif
            </div>
        @endforeach
    </div>
@endsection
