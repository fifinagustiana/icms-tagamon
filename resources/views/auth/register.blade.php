<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun Baru - Logistik Material Tagamon</title>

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
        .register-card {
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

        .submit-btn {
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
        .submit-btn:hover {
            background: #B91C1C;
            transform: translateY(-1.5px);
            box-shadow: 0 8px 25px rgba(220, 38, 38, 0.5);
        }
        .submit-btn:active {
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

        <!-- REGISTER CARD (DARK TRANSPARENT, NO WHITE BORDER) -->
        <div class="w-full max-w-[460px] register-card p-6 sm:p-8 relative z-10 text-white my-6">

            <!-- TOP BADGE (TAGAMON ARTHA LOGO) -->
            <div class="flex items-center justify-center mb-4">
                <div class="w-16 h-16 rounded-2xl bg-white/10 backdrop-blur-md flex items-center justify-center p-2 shadow-lg">
                    <img src="{{ asset('images/tagamon-logo.png') }}" alt="Logo Tagamon Artha" class="w-full h-full object-contain">
                </div>
            </div>

            <!-- TITLE & SUBTITLE -->
            <div class="text-center mb-6">
                <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white/10 backdrop-blur-sm border border-white/10 text-[11px] font-bold text-red-400 mb-2">
                    <span class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></span>
                    <span>PT TAGAMON ARTHA SELARAS</span>
                </div>
                <h1 class="font-display font-extrabold text-2xl text-white tracking-tight">
                    Buat Akun Baru
                </h1>
                <p class="text-xs text-white/70 font-medium mt-1">
                    Daftarkan akun staf/mandor logistik untuk mengakses sistem.
                </p>
            </div>

            <!-- REGISTER FORM -->
            <form method="POST" action="{{ route('register') }}" class="space-y-3.5">
                @csrf

                <!-- NAME FIELD -->
                <div>
                    <label for="name" class="block font-bold text-xs text-white/90 mb-1">
                        Nama Lengkap
                    </label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        class="form-input"
                        placeholder="Contoh: Budi Santoso"
                        value="{{ old('name') }}"
                        required
                        autofocus
                    >
                    @error('name')
                        <p class="text-xs font-bold text-red-400 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- EMAIL FIELD -->
                <div>
                    <label for="email" class="block font-bold text-xs text-white/90 mb-1">
                        Alamat Email
                    </label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-input"
                        placeholder="nama@email.com"
                        value="{{ old('email') }}"
                        required
                    >
                    @error('email')
                        <p class="text-xs font-bold text-red-400 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- PASSWORD FIELD -->
                <div>
                    <label for="password" class="block font-bold text-xs text-white/90 mb-1">
                        Kata Sandi
                    </label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-input"
                        placeholder="Minimal 8 karakter"
                        required
                    >
                    @error('password')
                        <p class="text-xs font-bold text-red-400 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- PASSWORD CONFIRMATION FIELD -->
                <div>
                    <label for="password_confirmation" class="block font-bold text-xs text-white/90 mb-1">
                        Ulangi Kata Sandi
                    </label>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        class="form-input"
                        placeholder="Ketik ulang kata sandi"
                        required
                    >
                </div>

                <!-- SUBMIT BUTTON -->
                <button type="submit" class="submit-btn !mt-5">
                    <span>Daftarkan Akun Sekarang</span>
                    <span>→</span>
                </button>
            </form>

            <!-- BACK TO LOGIN -->
            <div class="mt-5 text-center">
                <p class="text-xs font-medium text-white/80">
                    Sudah punya akun?
                    <a href="{{ route('login') }}" class="font-bold text-red-400 hover:text-red-300 hover:underline transition ml-1">
                        Masuk ke Akun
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
</body>
</html>

