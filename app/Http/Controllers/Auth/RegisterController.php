<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Core\Services\AuditService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService
    ) {
    }
    /**
     * Tampilkan form registrasi akun baru.
     */
    public function showRegistrationForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.register');
    }

    /**
     * Proses pendaftaran akun baru.
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name'                  => ['required', 'string', 'max:255'],
            'email'                 => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password'              => ['required', 'confirmed', Password::defaults()],
        ], [
            'name.required'         => 'Nama lengkap wajib diisi.',
            'email.required'        => 'Alamat email wajib diisi.',
            'email.email'           => 'Format email tidak valid.',
            'email.unique'          => 'Email ini sudah terdaftar di sistem.',
            'password.required'     => 'Kata sandi wajib diisi.',
            'password.confirmed'    => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = User::create([
            'name'      => $validated['name'],
            'email'     => $validated['email'],
            'is_active' => false,
            'password'  => Hash::make($validated['password']),
        ]);

        $this->auditService->log('auth.registered_pending_activation', $user, null, ['email' => $user->email], null, $user);

        return redirect()->route('login')->with('success', 'Pendaftaran berhasil! Akun Anda menunggu aktivasi dan penugasan role oleh Administrator.');
    }
}

