<?php

namespace App\Modules\Roles\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Roles\Models\Permission;
use App\Modules\Roles\Models\Role;
use App\Modules\Roles\Services\RoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function __construct(private RoleService $service) {}

    public function index(): View
    {
        abort_unless(auth()->user()->hasPermission('users.manage'), 403);
        $roles = Role::with('permissions')->orderBy('name')->get();

        return view('staff.roles.index', compact('roles'));
    }

    public function create(): View
    {
        abort_unless(auth()->user()->hasPermission('users.manage'), 403);
        $groups = Permission::orderBy('group')->orderBy('name')->get()->groupBy('group');

        return view('staff.roles.create', compact('groups'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('users.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:64', 'regex:/^[a-z0-9_]+$/'],
            'description' => ['nullable', 'string'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,slug'],
        ]);
        $this->service->create(auth()->user()->tenant_id, $data, $data['permissions'] ?? []);

        return redirect()->route('roles.index')->with('status', 'Custom role created.');
    }

    public function edit(Role $role): View
    {
        abort_unless(auth()->user()->hasPermission('users.manage'), 403);
        abort_unless($role->tenant_id === auth()->user()->tenant_id, 404);
        $groups = Permission::orderBy('group')->orderBy('name')->get()->groupBy('group');
        $role->load('permissions');

        return view('staff.roles.edit', compact('role', 'groups'));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('users.manage'), 403);
        abort_unless($role->tenant_id === auth()->user()->tenant_id, 404);
        abort_if($role->is_system, 403, 'System roles cannot be edited. Create a custom role instead.');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:64', 'regex:/^[a-z0-9_]+$/'],
            'description' => ['nullable', 'string'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,slug'],
        ]);
        $this->service->update($role, $data, $data['permissions'] ?? []);

        return redirect()->route('roles.index')->with('status', 'Role updated.');
    }
}
