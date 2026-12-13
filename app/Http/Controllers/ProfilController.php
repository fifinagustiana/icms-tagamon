<?php

namespace App\Http\Controllers;

use App\Domain\Core\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfilController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService
    ) {
    }

    public function edit(Request $request)
    {
        $user = $request->user()->load(['roles', 'assignedProyeks']);

        return view('profil.edit', ['user' => $user]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name'             => ['required', 'string', 'max:150'],
            'email'            => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'telepon'          => ['nullable', 'string', 'max:30'],
            'password'         => ['nullable', 'confirmed', 'min:8'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
        ]);

        $old = $user->only(['name', 'email', 'telepon']);

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->telepon = $data['telepon'] ?? $user->telepon;

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        $this->auditService->log('profile.updated', $user, $old, $user->only(['name', 'email', 'telepon']), null, $user);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}
