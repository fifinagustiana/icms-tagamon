<?php

namespace App\Http\Controllers\Core;

use App\Domain\Core\Models\Permission;
use App\Domain\Core\Models\Role;
use App\Domain\Core\Services\AuditService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService
    ) {
    }

    public function index()
    {
        $roles = Role::withCount(['users', 'permissions'])->orderBy('name')->get();

        return view('core.roles.index', compact('roles'));
    }

    public function create()
    {
        $permissionsByModule = Permission::orderBy('module')->orderBy('name')->get()->groupBy('module');

        return view('core.roles.create', compact('permissionsByModule'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:100'],
            'code'          => ['nullable', 'string', 'max:50', 'unique:roles,code'],
            'description'   => ['nullable', 'string'],
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $code = $data['code'] ?: Str::slug($data['name'], '_');

        $role = Role::create([
            'code'        => $code,
            'name'        => $data['name'],
            'description' => $data['description'] ?? null,
            'is_system'   => false,
        ]);

        $role->permissions()->sync($data['permissions'] ?? []);

        $this->auditService->log('role.created', $role, null, [
            'code' => $role->code,
            'name' => $role->name,
            'permission_ids' => $data['permissions'] ?? [],
        ], null, $request->user());

        return redirect()->route('core.roles.index')
            ->with('success', "Role {$role->name} berhasil dibuat.");
    }

    public function edit(Role $role)
    {
        $role->load('permissions');
        $permissionsByModule = Permission::orderBy('module')->orderBy('name')->get()->groupBy('module');

        return view('core.roles.edit', compact('role', 'permissionsByModule'));
    }

    public function update(Request $request, Role $role)
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role->id)],
            'description'   => ['nullable', 'string'],
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $old = [
            'name' => $role->name,
            'description' => $role->description,
            'permission_ids' => $role->permissions()->pluck('permissions.id')->all(),
        ];

        $role->update([
            'name'        => $data['name'],
            'description' => $data['description'] ?? null,
        ]);

        $role->permissions()->sync($data['permissions'] ?? []);

        $this->auditService->log('role.updated', $role, $old, [
            'name' => $role->name,
            'description' => $role->description,
            'permission_ids' => $data['permissions'] ?? [],
        ], null, $request->user());

        return redirect()->route('core.roles.index')
            ->with('success', "Role {$role->name} dan matriks permission berhasil diperbarui.");
    }
}
