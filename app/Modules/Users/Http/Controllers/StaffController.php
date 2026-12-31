<?php

namespace App\Modules\Users\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\TenantContext;
use App\Modules\Properties\Models\HotelProperty;
use App\Modules\Roles\Models\Role;
use App\Modules\Roles\Models\UserPropertyAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(auth()->user()->hasPermission('users.manage'), 403);
        $users = User::where('tenant_id', auth()->user()->tenant_id)
            ->with('roles')
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->input('search').'%')->orWhere('email', 'like', '%'.$request->input('search').'%')))
            ->latest()->paginate(15)->withQueryString();

        return view('staff.index', compact('users'));
    }

    public function create(): View
    {
        abort_unless(auth()->user()->hasPermission('users.manage'), 403);
        $roles = Role::orderBy('name')->get();
        $properties = auth()->user()->accessibleProperties()->get();

        return view('staff.create', compact('roles', 'properties'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('users.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->where('tenant_id', auth()->user()->tenant_id)],
            'password' => ['required', 'string', 'min:8'],
            'role_id' => ['nullable', 'integer', Rule::exists('roles', 'id')],
            'property_ids' => ['nullable', 'array'],
            'property_ids.*' => ['integer', Rule::exists('properties', 'id')->where('tenant_id', auth()->user()->tenant_id)],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        DB::transaction(function () use ($data) {
            $user = User::create([
                'tenant_id' => auth()->user()->tenant_id,
                'name' => $data['name'], 'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'status' => $data['status'] ?? 'active',
            ]);
            $this->assign($user, $data);
        });

        return redirect()->route('staff.index')->with('status', 'Staff member created.');
    }

    public function edit(User $user): View
    {
        abort_unless(auth()->user()->hasPermission('users.manage'), 403);
        abort_unless($user->tenant_id === auth()->user()->tenant_id, 404);
        $roles = Role::orderBy('name')->get();
        $properties = auth()->user()->accessibleProperties()->get();
        $user->load('roles', 'propertyAccess');

        return view('staff.edit', compact('user', 'roles', 'properties'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('users.manage'), 403);
        abort_unless($user->tenant_id === auth()->user()->tenant_id, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->where('tenant_id', auth()->user()->tenant_id)->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role_id' => ['nullable', 'integer', Rule::exists('roles', 'id')],
            'property_ids' => ['nullable', 'array'],
            'property_ids.*' => ['integer', Rule::exists('properties', 'id')->where('tenant_id', auth()->user()->tenant_id)],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        DB::transaction(function () use ($user, $data) {
            $user->fill(['name' => $data['name'], 'email' => $data['email'], 'status' => $data['status'] ?? 'active']);
            if (! empty($data['password'])) {
                $user->password = Hash::make($data['password']);
            }
            $user->save();
            $this->assign($user, $data, true);
        });

        return redirect()->route('staff.index')->with('status', 'Staff member updated.');
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('users.manage'), 403);
        abort_unless($user->tenant_id === auth()->user()->tenant_id, 404);
        abort_if($user->id === auth()->id(), 422, 'You cannot delete your own account.');
        $user->delete();

        return redirect()->route('staff.index')->with('status', 'Staff member deleted.');
    }

    private function assign(User $user, array $data, bool $replace = false): void
    {
        if ($replace) {
            $user->roles()->sync([]);
            $user->propertyAccess()->delete();
        }
        $roleId = $data['role_id'] ?? null;
        if ($roleId) {
            $user->roles()->syncWithoutDetaching([$roleId => ['tenant_id' => $user->tenant_id]]);
        }
        foreach ($data['property_ids'] ?? [] as $propertyId) {
            UserPropertyAccess::updateOrCreate(
                ['user_id' => $user->id, 'property_id' => $propertyId],
                ['tenant_id' => $user->tenant_id, 'role_id' => $roleId]
            );
        }
        $user->forgetPermissionCache();
    }
}
