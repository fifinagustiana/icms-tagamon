<?php

namespace App\Http\Controllers\Core;

use App\Domain\Core\Models\Role;
use App\Domain\Core\Services\AccessControlService;
use App\Domain\Core\Services\AuditService;
use App\Http\Controllers\Controller;
use App\Models\Proyek;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserAccessController extends Controller
{
    public function __construct(
        private readonly AccessControlService $accessControlService,
        private readonly AuditService $auditService
    ) {
    }

    public function index(Request $request)
    {
        $users = User::with(['roles', 'assignedProyeks'])
            ->when($request->q, function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->q}%")
                    ->orWhere('email', 'like', "%{$request->q}%")
                    ->orWhere('jabatan', 'like', "%{$request->q}%");
            })
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('core.users.index', compact('users'));
    }

    public function create()
    {
        $roles = Role::orderBy('name')->get();
        $proyeks = Proyek::orderBy('nama')->get();

        return view('core.users.create', compact('roles', 'proyeks'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:150'],
            'email'     => ['required', 'email', 'max:255', 'unique:users,email'],
            'jabatan'   => ['nullable', 'string', 'max:100'],
            'telepon'   => ['nullable', 'string', 'max:30'],
            'is_active' => ['required', 'boolean'],
            'password'  => ['required', 'string', 'min:8', 'confirmed'],
            'roles'     => ['required', 'array', 'min:1'],
            'roles.*'   => ['exists:roles,id'],
            'proyek_ids'   => ['nullable', 'array'],
            'proyek_ids.*' => ['exists:proyeks,id'],
        ]);

        $user = User::create([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'jabatan'   => $data['jabatan'] ?? null,
            'telepon'   => $data['telepon'] ?? null,
            'is_active' => (bool) $data['is_active'],
            'password'  => Hash::make($data['password']),
        ]);

        $this->accessControlService->syncUserRoles($user, $data['roles'], $request->user());

        foreach ($data['proyek_ids'] ?? [] as $proyekId) {
            $proyek = Proyek::find($proyekId);
            if ($proyek) {
                $this->accessControlService->assignUserToProject(
                    $user,
                    $proyek,
                    $data['jabatan'] ?: 'Anggota Proyek',
                    true,
                    $request->user()
                );
            }
        }

        $this->auditService->log('user.created', $user, null, [
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => $user->is_active,
        ], null, $request->user());

        return redirect()->route('core.users.index')
            ->with('success', 'User baru berhasil ditambahkan dan hak akses diterapkan.');
    }

    public function edit(User $user)
    {
        $user->load(['roles', 'projectMemberships.proyek']);
        $roles = Role::orderBy('name')->get();
        $proyeks = Proyek::orderBy('nama')->get();

        return view('core.users.edit', compact('user', 'roles', 'proyeks'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:150'],
            'email'     => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'jabatan'   => ['nullable', 'string', 'max:100'],
            'telepon'   => ['nullable', 'string', 'max:30'],
            'is_active' => ['required', 'boolean'],
            'password'  => ['nullable', 'string', 'min:8', 'confirmed'],
            'roles'     => ['required', 'array', 'min:1'],
            'roles.*'   => ['exists:roles,id'],
        ]);

        $old = $user->only(['name', 'email', 'jabatan', 'telepon', 'is_active']);

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->jabatan = $data['jabatan'] ?? null;
        $user->telepon = $data['telepon'] ?? null;
        $user->is_active = (bool) $data['is_active'];

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        $this->accessControlService->syncUserRoles($user, $data['roles'], $request->user());

        $this->auditService->log(
            'user.updated',
            $user,
            $old,
            $user->only(['name', 'email', 'jabatan', 'telepon', 'is_active']),
            null,
            $request->user()
        );

        return redirect()->route('core.users.edit', $user)
            ->with('success', 'Data user dan role berhasil diperbarui.');
    }

    public function assignProject(Request $request, User $user)
    {
        $data = $request->validate([
            'proyek_id'    => ['required', 'exists:proyeks,id'],
            'project_role' => ['required', 'string', 'max:60'],
        ]);

        $proyek = Proyek::findOrFail($data['proyek_id']);

        $this->accessControlService->assignUserToProject(
            $user,
            $proyek,
            $data['project_role'],
            true,
            $request->user()
        );

        return back()->with('success', "Akses proyek {$proyek->nama} berhasil ditambahkan untuk {$user->name}.");
    }

    public function removeProject(Request $request, User $user, Proyek $proyek)
    {
        $this->accessControlService->removeUserFromProject($user, $proyek, $request->user());

        return back()->with('success', "Akses proyek {$proyek->nama} berhasil dicabut.");
    }
}
