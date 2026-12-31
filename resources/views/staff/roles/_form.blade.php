@php $role = $role ?? new \App\Modules\Roles\Models\Role; $selected = old('permissions', $role->permissions->pluck('slug')->all()); @endphp
<div class="grid gap-4 sm:grid-cols-2">
    <div><label>Role name *</label><input name="name" value="{{ old('name', $role->name) }}" required placeholder="e.g. Night Auditor"></div>
    <div><label>Slug (optional)</label><input name="slug" value="{{ old('slug', $role->slug) }}" placeholder="night_auditor"></div>
    <div class="sm:col-span-2"><label>Description</label><input name="description" value="{{ old('description', $role->description) }}"></div>
</div>
<div class="mt-6">
    <p class="mb-2 text-sm font-bold">Permissions</p>
    @foreach ($groups as $group => $permissions)
        <div class="mb-4 rounded-xl border border-gray-200 p-4">
            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">{{ ucfirst($group) }}</p>
            <div class="grid gap-1.5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($permissions as $permission)
                    <label class="flex items-center gap-2 text-sm normal-case tracking-normal text-gray-800"><input type="checkbox" name="permissions[]" value="{{ $permission->slug }}" class="w-auto" @checked(in_array($permission->slug, $selected))> {{ $permission->name }}</label>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
