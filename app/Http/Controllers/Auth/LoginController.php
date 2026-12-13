<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Core\Services\AuditService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService
    ) {
    }
    /**
     * Tampilkan halaman login.
     */
    public function showLoginForm()
    {
        // Kalau sudah login, langsung lempar ke dashboard — tidak perlu login lagi.
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    /**
     * Proses login (dipanggil saat tombol "Login" di form ditekan).
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password yang kamu masukkan salah.',
            ]);
        }

        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Akun Anda belum aktif atau dinonaktifkan. Hubungi Administrator.',
            ]);
        }

        $user->forceFill(['last_login_at' => now()])->save();
        $request->session()->regenerate();

        $this->auditService->log('auth.login', $user, null, ['email' => $user->email], null, $user);

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Proses logout.
     */
    public function logout(Request $request)
    {
        $user = $request->user();
        if ($user) {
            $this->auditService->log('auth.logout', $user, null, ['email' => $user->email], null, $user);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
