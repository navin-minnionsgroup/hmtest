@php $user = $user ?? new \App\Models\User; $selectedRole = old('role_id', $user->roles->first()?->id); $selectedProps = old('property_ids', $user->propertyAccess->pluck('property_id')->all()); @endphp
<div class="grid gap-4 sm:grid-cols-2">
    <div><label>Full name *</label><input name="name" value="{{ old('name', $user->name) }}" required></div>
    <div><label>Email *</label><input name="email" type="email" value="{{ old('email', $user->email) }}" required></div>
    <div><label>{{ $user->exists ? 'New password (blank = unchanged)' : 'Password *' }}</label><input name="password" type="password" {{ $user->exists ? '' : 'required' }} autocomplete="new-password"></div>
    <div><label>Status</label><select name="status"><option value="active" @selected(old('status', $user->status ?? 'active') === 'active')>Active</option><option value="inactive" @selected(old('status', $user->status) === 'inactive')>Inactive</option></select></div>
    <div><label>Role</label><select name="role_id"><option value="">No role</option>
        @foreach ($roles as $role)<option value="{{ $role->id }}" @selected($selectedRole == $role->id)>{{ $role->name }}{{ $role->is_system ? '' : ' (custom)' }}</option>@endforeach
    </select></div>
    <div><label>Properties this user can access</label>
        <div class="space-y-1 rounded-lg border border-gray-200 p-3">
            @forelse ($properties as $property)
                <label class="flex items-center gap-2 text-sm normal-case tracking-normal text-gray-800"><input type="checkbox" name="property_ids[]" value="{{ $property->id }}" class="w-auto" @checked(in_array($property->id, $selectedProps))> {{ $property->name }} ({{ $property->code }})</label>
            @empty
                <p class="text-sm text-gray-500">No properties yet — create one first.</p>
            @endforelse
        </div>
    </div>
</div>
