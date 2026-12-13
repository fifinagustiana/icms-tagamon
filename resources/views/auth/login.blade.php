<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Logistik Material Tagamon</title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Helvetica, Arial, sans-serif;
            background-color: #0B0F17;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow-x: hidden;
        }

        .font-display {
            font-family: Helvetica, Arial, sans-serif;
            font-weight: 700;
        }

        /* Seamless Dark Glassmorphic Card (No Border, Clean Frosted) */
        .login-card {
            background: rgba(18, 24, 34, 0.58);
            backdrop-filter: blur(32px) saturate(180%);
            -webkit-backdrop-filter: blur(32px) saturate(180%);
            border: none !important;
            border-radius: 2rem;
            box-shadow: 0 30px 70px -15px rgba(0, 0, 0, 0.65);
            transition: all 0.25s ease;
        }

        .form-input {
            width: 100%;
            height: 48px;
            padding: 0 16px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 0.85rem;
            outline: none;
            background: rgba(255, 255, 255, 0.08);
            color: #FFFFFF;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }
        .form-input::placeholder {
            color: rgba(255, 255, 255, 0.45);
        }
        .form-input:focus {
            border-color: #DC2626;
            background: rgba(255, 255, 255, 0.14);
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.25);
        }

        .login-btn {
            width: 100%;
            height: 48px;
            border-radius: 0.85rem;
            background: #DC2626;
            color: #FFFFFF;
            font-family: Helvetica, Arial, sans-serif;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.02em;
            cursor: pointer;
            box-shadow: 0 6px 20px rgba(220, 38, 38, 0.4);
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .login-btn:hover {
            background: #B91C1C;
            transform: translateY(-1.5px);
            box-shadow: 0 8px 25px rgba(220, 38, 38, 0.5);
        }
        .login-btn:active {
            transform: translateY(1px);
        }
    </style>
</head>
<body class="min-h-screen flex flex-col justify-between relative overflow-x-hidden text-white">

    <!-- FULL SCREEN BLURRED BACKGROUND (COVERS 100% OF SCREEN INCLUDING FOOTER) -->
    <div class="fixed inset-0 -z-10 overflow-hidden pointer-events-none select-none">
        <div class="w-full h-full bg-cover bg-center bg-no-repeat scale-110 filter blur-[8px] brightness-[0.7]" style="background-image: url('{{ asset('images/login-bg.jpg') }}');"></div>
        <div class="absolute inset-0 bg-slate-950/45"></div>
    </div>

    <!-- MAIN CONTAINER -->
    <main class="flex-1 flex items-center justify-center p-4 sm:p-6 relative">

        <!-- LOGIN CARD (DARK TRANSPARENT, NO WHITE BORDER) -->
        <div class="w-full max-w-[430px] login-card p-6 sm:p-8 relative z-10 text-white">

            <!-- TOP BADGE (TAGAMON ARTHA LOGO) -->
            <div class="flex items-center justify-center mb-4">
                <div class="w-20 h-20 rounded-2xl bg-white/10 backdrop-blur-md flex items-center justify-center p-2.5 shadow-lg">
                    <img src="{{ asset('images/tagamon-logo.png') }}" alt="Logo Tagamon Artha" class="w-full h-full object-contain">
                </div>
            </div>

            <!-- TITLE & SUBTITLE -->
            <div class="text-center mb-6">
                <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white/10 backdrop-blur-sm border border-white/10 text-[11px] font-bold text-red-400 mb-2.5">
                    <span class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></span>
                    <span>PT TAGAMON ARTHA SELARAS</span>
                </div>
                <h1 class="font-display font-extrabold text-2xl text-white tracking-tight">
                    Sistem Logistik Material
                </h1>
                <p class="text-xs text-white/70 font-medium mt-1">
                    Portal pengadaan, kontrol stok material, dan distribusi proyek kontraktor.
                </p>
            </div>

            <!-- LOGIN FORM -->
            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf

                <!-- EMAIL FIELD -->
                <div>
                    <label for="email" class="block font-bold text-xs text-white/90 mb-1.5">
                        Alamat Email
                    </label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-input"
                        placeholder="admin@gmail.com"
                        value="{{ old('email') }}"
                        required
                        autofocus
                    >
                    @error('email')
                        <p class="text-xs font-bold text-red-400 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- PASSWORD FIELD -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block font-bold text-xs text-white/90">
                            Kata Sandi
                        </label>
                        <a href="#" class="text-[11px] font-bold text-red-400 hover:text-red-300 transition">
                            Lupa password?
                        </a>
                    </div>
                    <div class="relative">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-input pr-11"
                            placeholder="••••••••"
                            required
                        >
                        <button
                            type="button"
                            id="passwordToggle"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg flex items-center justify-center text-white/60 hover:text-white transition"
                            aria-label="Tampilkan password"
                        >
                            <svg id="eyeIcon" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <p class="text-xs font-bold text-red-400 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- REMEMBER ME -->
                <div class="flex items-center gap-2 pt-1">
                    <input
                        type="checkbox"
                        id="remember"
                        name="remember"
                        class="w-4 h-4 rounded border-white/20 bg-white/10 text-red-600 focus:ring-0 cursor-pointer"
                    >
                    <label for="remember" class="text-xs font-bold text-white/80 cursor-pointer select-none">
                        Ingat saya di perangkat ini
                    </label>
                </div>

                <!-- SUBMIT BUTTON -->
                <button type="submit" class="login-btn mt-2">
                    <span>Masuk ke Dashboard</span>
                    <span>→</span>
                </button>
            </form>

            <!-- REGISTER / CREATE ACCOUNT LINK -->
            <div class="mt-5 text-center">
                <p class="text-xs font-medium text-white/80">
                    Belum punya akun?
                    <a href="{{ route('register') }}" class="font-bold text-red-400 hover:text-red-300 hover:underline transition ml-1">
                        Daftar Akun Baru
                    </a>
                </p>
            </div>

            <!-- FOOTER NOTICE -->
            <div class="mt-6 pt-4 border-t border-white/10 text-center">
                <p class="text-[11px] font-bold text-white/60 flex items-center justify-center gap-2">
                    <span>🧱 Material Terdata</span>
                    <span>•</span>
                    <span>🚚 Armada Siap</span>
                    <span>•</span>
                    <span>🏗️ Proyek Terpadu</span>
                </p>
            </div>
        </div>
    </main>

    <!-- FOOTER -->
    <footer class="text-center py-3 text-xs font-semibold text-white/90 drop-shadow-md">
        <p>© {{ date('Y') }} PT Tagamon Artha Selaras • Sistem Informasi Logistik Material</p>
    </footer>

    <!-- SCRIPT PASSWORD TOGGLE -->
    <script>
        const passwordInput = document.getElementById('password');
        const passwordToggle = document.getElementById('passwordToggle');
        const eyeIcon = document.getElementById('eyeIcon');

        passwordToggle.addEventListener('click', function () {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';

            if (isPassword) {
                eyeIcon.innerHTML = `
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                `;
            } else {
                eyeIcon.innerHTML = `
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                `;
            }
        });
    </script>
</body>
</html>