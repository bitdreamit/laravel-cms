<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Central\User;
use App\Models\Central\TenantUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $tenantUserIds = TenantUser::where('tenant_id', tenant('id'))->pluck('user_id');
        $users = User::whereIn('id', $tenantUserIds)
            ->with(['tenantUsers' => fn($q) => $q->where('tenant_id', tenant('id'))])
            ->paginate(20);

        return $this->respond($request, 'admin.users.index', [
            'users' => $users,
            'page-title' => 'Users',
        ]);
    }

    public function create(Request $request)
    {
        return response()->view('admin.users.form', [
            'user' => null,
            'roles' => ['owner', 'admin', 'editor', 'author', 'contributor', 'viewer'],
            'page-title' => 'Invite User',
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:200',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|in:owner,admin,editor,author,contributor,viewer',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        TenantUser::create([
            'tenant_id' => tenant('id'),
            'user_id' => $user->id,
            'role' => $data['role'],
            'invited_by' => auth()->id(),
            'joined_at' => now(),
        ]);

        return $this->redirectOrJson(
            $request,
            'admin.users.index',
            ['data' => $user],
            "User \"{$user->email}\" added."
        );
    }

    public function show(Request $request, string $id)
    {
        $user = User::findOrFail($id);
        $tenantUser = TenantUser::where('tenant_id', tenant('id'))->where('user_id', $id)->firstOrFail();

        return $this->respond($request, 'admin.users.show', [
            'user' => $user,
            'tenantUser' => $tenantUser,
            'page-title' => $user->name,
        ]);
    }

    public function edit(Request $request, string $id)
    {
        $user = User::findOrFail($id);
        $tenantUser = TenantUser::where('tenant_id', tenant('id'))->where('user_id', $id)->firstOrFail();

        return response()->view('admin.users.form', [
            'user' => $user,
            'tenantUser' => $tenantUser,
            'roles' => ['owner', 'admin', 'editor', 'author', 'contributor', 'viewer'],
            'page-title' => "Edit: {$user->name}",
        ]);
    }

    public function update(Request $request, string $id)
    {
        $user = User::findOrFail($id);
        $tenantUser = TenantUser::where('tenant_id', tenant('id'))->where('user_id', $id)->firstOrFail();

        $data = $request->validate([
            'name' => 'string|max:200',
            'email' => 'email|unique:users,email,' . $id,
            'role' => 'in:owner,admin,editor,author,contributor,viewer',
            'is_active' => 'boolean',
        ]);

        $user->update($request->only(['name', 'email']));
        if (isset($data['is_active'])) {
            $user->update(['is_active' => $data['is_active']]);
        }
        if (isset($data['role'])) {
            $tenantUser->update(['role' => $data['role']]);
        }

        return $this->afterMutation(
            $request,
            'admin.users.index',
            ['data' => $user],
            "User \"{$user->email}\" updated."
        );
    }

    public function destroy(Request $request, string $id)
    {
        $tenantUser = TenantUser::where('tenant_id', tenant('id'))->where('user_id', $id)->firstOrFail();
        $email = $tenantUser->user?->email ?? $id;
        $tenantUser->delete();

        return $this->afterMutation(
            $request,
            'admin.users.index',
            ['deleted' => true],
            "User \"{$email}\" removed from this site."
        );
    }
}
