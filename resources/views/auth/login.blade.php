<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login — Swarna POS</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-swarna.png') }}">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Google Fonts: Inter & JetBrains Mono -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">

    <!-- Font Awesome 6.4.0 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50:  '#eff6ff',
                            100: '#dbeafe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            900: '#1e3a8a',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    }
                }
            }
        }
    </script>
</head>
<body class="min-h-screen bg-slate-950 font-sans text-slate-800 flex items-center justify-center p-4 relative overflow-x-hidden">

    <!-- Decorative Background Glow -->
    <div class="pointer-events-none fixed inset-0 overflow-hidden">
        <div class="absolute -top-32 -left-32 w-96 h-96 rounded-full bg-brand-600/20 blur-3xl"></div>
        <div class="absolute -bottom-32 -right-32 w-96 h-96 rounded-full bg-emerald-500/15 blur-3xl"></div>
    </div>

    <div class="relative z-10 w-full max-w-4xl grid grid-cols-1 md:grid-cols-12 bg-white rounded-2xl shadow-2xl overflow-hidden border border-slate-800/10">

        <!-- Left Branding Panel -->
        <div class="md:col-span-5 bg-slate-900 text-white p-8 flex flex-col justify-between relative overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-br from-brand-600/25 via-transparent to-emerald-500/10 pointer-events-none"></div>

            <div class="relative z-10">
                <div class="inline-flex items-center gap-3 mb-6">
                    <div class="w-11 h-11 rounded-xl bg-white p-1.5 flex items-center justify-center shadow-lg overflow-hidden">
                        <img src="{{ asset('images/logo-swarna.png') }}" alt="Logo Swarna" class="w-full h-full object-contain">
                    </div>
                    <div>
                        <h1 class="font-extrabold text-lg tracking-tight leading-none">Swarna POS</h1>
                        <p class="text-xs text-slate-400 mt-1">Sistem Kasir Toko Elektronik</p>
                    </div>
                </div>

                <h2 class="text-2xl font-bold leading-snug mb-3">
                    Kelola Transaksi &amp; Stok Lebih Cepat dan Aman.
                </h2>
                <p class="text-xs text-slate-300 leading-relaxed">
                    Dilengkapi kontrol akses multi-role (Admin &amp; Kasir) serta dukungan pembayaran Tunai, QRIS, Transfer Bank, dan Kartu Debit EDC.
                </p>
            </div>

            <div class="relative z-10 mt-8 pt-6 border-t border-slate-800 space-y-2.5 text-xs text-slate-300">
                <div class="flex items-center gap-2.5">
                    <span class="w-6 h-6 rounded-lg bg-slate-800 text-brand-400 flex items-center justify-center">
                        <i class="fa-solid fa-shield-halved text-xs"></i>
                    </span>
                    <span>Proteksi Role Admin &amp; Kasir</span>
                </div>
                <div class="flex items-center gap-2.5">
                    <span class="w-6 h-6 rounded-lg bg-slate-800 text-emerald-400 flex items-center justify-center">
                        <i class="fa-solid fa-qrcode text-xs"></i>
                    </span>
                    <span>Multi-Metode Pembayaran Terintegrasi</span>
                </div>
                <p class="text-[11px] text-slate-500 pt-2">&copy; {{ date('Y') }} Toko Elektronik Swarna</p>
            </div>
        </div>

        <!-- Right Login Form Panel -->
        <div class="md:col-span-7 p-7 sm:p-10 flex flex-col justify-center bg-white">
            <div class="mb-6">
                <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-semibold bg-brand-50 text-brand-700 mb-2">
                    Autentikasi Pengguna
                </span>
                <h2 class="text-2xl font-extrabold text-slate-900">Masuk ke Akun Anda</h2>
                <p class="text-xs text-slate-500 mt-1">Silakan masukkan kredensial akun Admin atau Kasir untuk melanjutkan.</p>
            </div>

            @if(session('success'))
                <div class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-medium flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-emerald-600"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium flex items-start gap-2">
                    <i class="fa-solid fa-circle-exclamation text-rose-600 mt-0.5"></i>
                    <div>
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                            <i class="fa-solid fa-envelope text-xs"></i>
                        </span>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="admin@majujaya.com"
                            class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border {{ $errors->has('email') ? 'border-rose-400 focus:ring-rose-500' : 'border-slate-300 focus:ring-brand-500' }} rounded-xl text-sm text-slate-900 focus:bg-white focus:ring-2 focus:border-brand-500 outline-none transition"
                        >
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                            <i class="fa-solid fa-lock text-xs"></i>
                        </span>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••"
                            class="w-full pl-10 pr-10 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm text-slate-900 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none transition"
                        >
                        <button
                            type="button"
                            onclick="togglePassword()"
                            aria-label="Tampilkan atau sembunyikan password"
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 transition"
                        >
                            <i id="togglePasswordIcon" class="fa-solid fa-eye text-xs"></i>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        <span class="text-xs text-slate-600">Ingat sesi saya</span>
                    </label>
                </div>

                <button
                    type="submit"
                    class="w-full py-2.5 px-4 bg-brand-600 hover:bg-brand-700 active:bg-brand-800 text-white font-bold text-sm rounded-xl shadow-lg shadow-brand-600/25 transition flex items-center justify-center gap-2"
                >
                    <i class="fa-solid fa-right-to-bracket"></i>
                    <span>Masuk ke Sistem Kasir</span>
                </button>
            </form>

            <!-- Quick Demo Account Helper -->
            <div class="mt-6 pt-5 border-t border-slate-200">
                <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-2.5">
                    Akun Default (Klik untuk isi cepat):
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <button
                        type="button"
                        onclick="fillDemoAccount('admin@majujaya.com', 'password')"
                        class="text-left p-2.5 rounded-xl border border-slate-200 hover:border-brand-400 hover:bg-brand-50/50 transition group"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-800 group-hover:text-brand-700">Admin</span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-brand-100 text-brand-700 font-semibold">Full Akses</span>
                        </div>
                        <div class="font-mono text-[11px] text-slate-500 mt-0.5">admin@majujaya.com</div>
                    </button>

                    <button
                        type="button"
                        onclick="fillDemoAccount('kasir@majujaya.com', 'password')"
                        class="text-left p-2.5 rounded-xl border border-slate-200 hover:border-emerald-400 hover:bg-emerald-50/50 transition group"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-800 group-hover:text-emerald-700">Kasir</span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 font-semibold">POS &amp; Struk</span>
                        </div>
                        <div class="font-mono text-[11px] text-slate-500 mt-0.5">kasir@majujaya.com</div>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const icon  = document.getElementById('togglePasswordIcon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        function fillDemoAccount(email, password) {
            document.getElementById('email').value    = email;
            document.getElementById('password').value = password;
            sessionStorage.setItem('activeTab', 'kasir');
        }
    </script>
</body>
</html>
