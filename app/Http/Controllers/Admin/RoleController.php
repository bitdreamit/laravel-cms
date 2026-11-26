<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Permission;
use App\Models\Tenant\Role;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function index(Request $request)
    {
        $roles = Role::where('team_id', tenant('id'))->with('permissions')->paginate(20);

        return $this->respond($request, 'admin.roles.index', [
            'roles' => $roles,
            'page-title' => 'Roles & Permissions',
        ]);
    }

    public function create(Request $request)
    {
        return response()->view('admin.roles.form', [
            'role' => null,
            'allPermissions' => Permission::where('team_id', tenant('id'))->orWhereNull('team_id')->get(),
            'page-title' => 'Create Role',
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'permissions' => 'array',
            'permissions.*' => 'string',
        ]);

        $role = Role::create([
            'name' => $data['name'],
            'guard_name' => 'web',
            'team_id' => tenant('id'),
        ]);

        if (! empty($data['permissions'])) {
            $permissions = Permission::whereIn('name', $data['permissions'])->get();
            $role->syncPermissions($permissions);
        }

        return $this->redirectOrJson(
            $request,
            'admin.roles.index',
            ['data' => $role->load('permissions')],
            "Role \"{$role->name}\" created."
        );
    }

    public function show(Request $request, string $id)
    {
        $role = Role::where('team_id', tenant('id'))->where('id', $id)->with('permissions')->firstOrFail();

        return $this->respond($request, 'admin.roles.form', [
            'role' => $role,
            'allPermissions' => Permission::where('team_id', tenant('id'))->orWhereNull('team_id')->get(),
            'page-title' => "Role: {$role->name}",
        ]);
    }

    public function edit(Request $request, string $id)
    {
        return $this->show($request, $id);
    }

    public function update(Request $request, string $id)
    {
        $role = Role::where('team_id', tenant('id'))->where('id', $id)->firstOrFail();

        $data = $request->validate([
            'name' => 'string|max:100',
            'permissions' => 'array',
        ]);

        $role->update(['name' => $data['name'] ?? $role->name]);

        if (isset($data['permissions'])) {
            $permissions = Permission::whereIn('name', $data['permissions'])->get();
            $role->syncPermissions($permissions);
        }

        return $this->afterMutation(
            $request,
            'admin.roles.index',
            ['data' => $role->load('permissions')],
            "Role \"{$role->name}\" updated."
        );
    }

    public function destroy(Request $request, string $id)
    {
        $role = Role::where('team_id', tenant('id'))->where('id', $id)->firstOrFail();
        $name = $role->name;
        $role->delete();

        return $this->afterMutation(
            $request,
            'admin.roles.index',
            ['deleted' => true],
            "Role \"{$name}\" deleted."
        );
    }

    public function permissions(Request $request)
    {
        $permissions = Permission::where('team_id', tenant('id'))->orWhereNull('team_id')->get();

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($permissions);
        }

        return response()->view('admin.roles.permissions', [
            'permissions' => $permissions,
            'page-title' => 'All Permissions',
        ]);
    }
}
