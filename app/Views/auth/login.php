<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — KELANA</title>

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600..800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="<?= base_url('assets/css/fontawesome.min.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <script src="<?= base_url('assets/js/tailwind.js') ?>"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        canvas: '#fffaf5',
                        surface: '#ffffff',
                        ink: '#26170e',
                        'ink-soft': '#6e5a4c',
                        'ink-faint': '#a8958a',
                        line: '#f5e6d8',
                        brand: {
                            50: '#fff7ed', 100: '#ffedd5', 200: '#fed7aa', 300: '#fdba74',
                            400: '#fb923c', 500: '#f97316', 600: '#ea580c', 700: '#c2410c',
                            800: '#9a3412', 900: '#7c2d12',
                        },
                        success: { 50: '#ecfdf3', 500: '#15803d' },
                        danger:  { 50: '#fef2f2', 500: '#dc2626' },
                    },
                    fontFamily: {
                        display: ['"Bricolage Grotesque"', 'sans-serif'],
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    borderRadius: { card: '1.75rem', field: '1rem' },
                    boxShadow: {
                        soft: '0 1px 2px rgb(124 45 18 / 0.04), 0 10px 30px -12px rgb(124 45 18 / 0.14)',
                        lift: '0 2px 6px rgb(124 45 18 / 0.06), 0 22px 44px -18px rgb(234 88 12 / 0.45)',
                        glow: '0 0 0 4px rgb(249 115 22 / 0.2)',
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>

<body class="h-full font-sans bg-canvas text-ink antialiased">
<div class="min-h-full flex" x-data="{
    showPass: false,
    showDemo: false,
    fillDemo(email, pass) {
        const emailEl = document.getElementById('email');
        const passEl = document.getElementById('password');
        if (emailEl && passEl) {
            emailEl.value = email;
            passEl.value = pass;
            emailEl.focus();
        }
    }
}">

    <!-- Left Hero Panel -->
    <div class="hidden lg:flex lg:w-1/2 xl:w-[55%] relative overflow-hidden">
        <!-- Background Image -->
        <img src="<?= base_url('img/destinations/raja-ampat.jpg') ?>"
             alt="Raja Ampat"
             class="absolute inset-0 w-full h-full object-cover">

        <!-- Gradient Overlay -->
        <div class="absolute inset-0 bg-gradient-to-t from-brand-900/90 via-brand-800/50 to-brand-700/30"></div>

        <!-- Content over image -->
        <div class="relative z-10 flex flex-col justify-between p-10 xl:p-14 w-full">
            <!-- Logo top -->
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-full bg-white/20 backdrop-blur-sm flex items-center justify-center border border-white/30">
                    <i class="fa-solid fa-compass text-white text-lg"></i>
                </div>
                <span class="font-display text-2xl font-bold text-white tracking-tight">KELANA</span>
            </div>

            <!-- Center text -->
            <div class="max-w-md">
                <h1 class="font-display text-4xl xl:text-5xl font-extrabold text-white leading-tight mb-4">
                    Rencanakan Liburan <br>
                    <span class="text-brand-300">Sempurna</span> dengan AI
                </h1>
                <p class="text-white/80 text-lg leading-relaxed">
                    Itinerary cerdas, packing list otomatis, estimasi pengeluaran, dan rencana darurat — semua dalam satu aplikasi.
                </p>
            </div>

            <!-- Testimonial / Stats -->
            <div class="flex items-center gap-6">
                <div class="flex -space-x-2">
                    <div class="w-9 h-9 rounded-full bg-brand-400 border-2 border-white/30 flex items-center justify-center text-white text-xs font-bold">D</div>
                    <div class="w-9 h-9 rounded-full bg-brand-500 border-2 border-white/30 flex items-center justify-center text-white text-xs font-bold">A</div>
                    <div class="w-9 h-9 rounded-full bg-brand-600 border-2 border-white/30 flex items-center justify-center text-white text-xs font-bold">R</div>
                </div>
                <div>
                    <p class="text-white font-semibold text-sm">500+ Traveler Bergabung</p>
                    <div class="flex items-center gap-1 mt-0.5">
                        <i class="fa-solid fa-star text-yellow-400 text-xs"></i>
                        <i class="fa-solid fa-star text-yellow-400 text-xs"></i>
                        <i class="fa-solid fa-star text-yellow-400 text-xs"></i>
                        <i class="fa-solid fa-star text-yellow-400 text-xs"></i>
                        <i class="fa-solid fa-star text-yellow-400 text-xs"></i>
                        <span class="text-white/70 text-xs ml-1">4.9/5</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Floating Cards -->
        <div class="absolute top-24 right-8 xl:right-14 bg-white/15 backdrop-blur-md rounded-2xl px-4 py-3 border border-white/20">
            <div class="flex items-center gap-2 text-white text-sm">
                <i class="fa-solid fa-wand-magic-sparkles text-brand-300"></i>
                <span class="font-medium">AI-Powered Itinerary</span>
            </div>
        </div>
        <div class="absolute bottom-32 right-10 xl:right-16 bg-white/15 backdrop-blur-md rounded-2xl px-4 py-3 border border-white/20">
            <div class="flex items-center gap-2 text-white text-sm">
                <i class="fa-solid fa-map-location-dot text-brand-300"></i>
                <span class="font-medium">90+ Destinasi Indonesia</span>
            </div>
        </div>
    </div>

    <!-- Right Form Panel -->
    <div class="flex-1 flex items-center justify-center px-6 py-10 sm:px-12 lg:px-16 xl:px-20">
        <div class="w-full max-w-md">
            <!-- Mobile logo -->
            <div class="lg:hidden flex items-center gap-3 mb-8 justify-center">
                <div class="w-11 h-11 rounded-full bg-brand-500 flex items-center justify-center">
                    <i class="fa-solid fa-compass text-white text-lg"></i>
                </div>
                <span class="font-display text-2xl font-bold text-ink tracking-tight">KELANA</span>
            </div>

            <!-- Header -->
            <div class="mb-8">
                <h2 class="font-display text-3xl font-extrabold text-ink">Selamat Datang! 👋</h2>
                <p class="text-ink-soft mt-2">Masuk ke akun Anda untuk melanjutkan petualangan.</p>
            </div>

            <!-- Error Messages -->
            <?php if (session('error')): ?>
            <div class="mb-6 bg-danger-50 border border-red-200 text-danger-500 rounded-field px-4 py-3 text-sm flex items-start gap-2">
                <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                <span><?= session('error') ?></span>
            </div>
            <?php endif; ?>

            <?php if (session('errors') && is_array(session('errors'))): ?>
            <div class="mb-6 bg-danger-50 border border-red-200 text-danger-500 rounded-field px-4 py-3 text-sm space-y-1">
                <?php foreach (session('errors') as $err): ?>
                <p class="flex items-start gap-2">
                    <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                    <span><?= esc($err) ?></span>
                </p>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <?php if (session('message')): ?>
            <div class="mb-6 bg-success-50 border border-green-200 text-success-500 rounded-field px-4 py-3 text-sm flex items-start gap-2">
                <i class="fa-solid fa-circle-check mt-0.5"></i>
                <span><?= session('message') ?></span>
            </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form action="<?= url_to('login') ?>" method="POST" class="space-y-5">
                <?= csrf_field() ?>

                <!-- Email -->
                <div>
                    <label for="email" class="block text-sm font-semibold text-ink mb-1.5">Email</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-ink-faint">
                            <i class="fa-solid fa-envelope text-sm"></i>
                        </span>
                        <input type="email" id="email" name="email"
                               value="<?= old('email') ?>"
                               placeholder="nama@email.com"
                               required autofocus
                               class="w-full pl-11 pr-4 py-3 bg-surface border border-line rounded-field text-ink placeholder:text-ink-faint/60
                                      focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition">
                    </div>
                </div>

                <!-- Password -->
                <div>
                    <label for="password" class="block text-sm font-semibold text-ink mb-1.5">Password</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-ink-faint">
                            <i class="fa-solid fa-lock text-sm"></i>
                        </span>
                        <input :type="showPass ? 'text' : 'password'" id="password" name="password"
                               placeholder="••••••••"
                               required
                               class="w-full pl-11 pr-12 py-3 bg-surface border border-line rounded-field text-ink placeholder:text-ink-faint/60
                                      focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition">
                        <button type="button" @click="showPass = !showPass"
                                class="absolute right-4 top-1/2 -translate-y-1/2 text-ink-faint hover:text-ink transition">
                            <i class="fa-solid" :class="showPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                        </button>
                    </div>
                </div>

                <!-- Remember Me & Forgot Password -->
                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 cursor-pointer group">
                        <input type="checkbox" name="remember" value="1" checked
                               class="w-4 h-4 rounded border-line text-brand-500 focus:ring-brand-500/30 accent-brand-500">
                        <span class="text-sm text-ink-soft group-hover:text-ink transition">Ingat saya</span>
                    </label>
                    <a href="<?= site_url('/login/magic-link') ?>" class="text-xs font-bold text-brand-600 hover:text-brand-700 hover:underline transition">
                        Lupa password?
                    </a>
                </div>

                <!-- Submit -->
                <button type="submit"
                        class="w-full py-3.5 bg-brand-500 hover:bg-brand-600 text-white font-bold rounded-full shadow-lift
                               hover:shadow-xl transition-all duration-200 flex items-center justify-center gap-2 text-base">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    Masuk
                </button>
            </form>

            <!-- Divider -->
            <div class="my-6 flex items-center gap-3">
                <div class="flex-1 h-px bg-line"></div>
                <span class="text-xs text-ink-faint font-medium uppercase tracking-wide">atau masuk dengan</span>
                <div class="flex-1 h-px bg-line"></div>
            </div>

            <!-- Google Sign-In Button -->
            <a href="<?= site_url('/auth/google') ?>"
               class="w-full py-3 px-4 bg-white hover:bg-canvas text-ink font-bold rounded-full border border-line shadow-soft hover:shadow-card transition flex items-center justify-center gap-3 text-sm group mb-6">
                <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24">
                    <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                    <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.1-6.72-4.93H1.25v3.15C3.26 21.36 7.33 24 12 24Z"/>
                    <path fill="#FBBC05" d="M5.28 14.27c-.25-.72-.38-1.49-.38-2.27s.13-1.55.38-2.27V6.58H1.25C.45 8.18 0 9.98 0 12s.45 3.82 1.25 5.42l4.03-3.15Z"/>
                    <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.33 0 3.26 2.64 1.25 6.58l4.03 3.15c.95-2.83 3.6-4.98 6.72-4.98Z"/>
                </svg>
                <span>Lanjutkan dengan Google</span>
            </a>

            <!-- Register Link -->
            <p class="text-center text-ink-soft text-sm">
                Belum punya akun?
                <a href="<?= url_to('register') ?>" class="text-brand-500 hover:text-brand-600 font-semibold transition">
                    Daftar Sekarang <i class="fa-solid fa-arrow-right text-xs"></i>
                </a>
            </p>

            <!-- Demo Credentials -->
            <div class="mt-8">
                <button @click="showDemo = !showDemo"
                        class="w-full flex items-center justify-center gap-2 text-xs text-ink-faint hover:text-ink-soft transition cursor-pointer">
                    <i class="fa-solid fa-flask"></i>
                    <span>Akun Demo untuk Evaluasi</span>
                    <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200" :class="showDemo && 'rotate-180'"></i>
                </button>

                <div x-show="showDemo" x-cloak x-transition
                     class="mt-3 bg-brand-50 border border-brand-200 rounded-card p-4 space-y-2.5">
                    <p class="text-xs font-semibold text-brand-800 flex items-center justify-between">
                        <span class="flex items-center gap-1.5"><i class="fa-solid fa-info-circle"></i> Kredensial Demo</span>
                        <span class="text-[10px] text-brand-600 font-normal">Klik untuk isi otomatis</span>
                    </p>

                    <div class="space-y-2 text-xs">
                        <button type="button" @click="fillDemo('superadmin@kelana.test', 'SuperAdmin123!')"
                                class="w-full flex items-center justify-between bg-white/80 hover:bg-white border border-transparent hover:border-brand-300 rounded-field px-3 py-2 transition text-left cursor-pointer group shadow-xs">
                            <div>
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 bg-brand-500 text-white rounded text-[10px] font-bold">ADMIN</span>
                                <span class="text-ink-soft ml-1.5 font-medium group-hover:text-brand-600 transition">superadmin@kelana.test</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="text-ink-faint font-mono text-[11px]">SuperAdmin123!</span>
                                <i class="fa-solid fa-arrow-turn-down text-[10px] text-brand-500 opacity-0 group-hover:opacity-100 transition"></i>
                            </div>
                        </button>
                        <button type="button" @click="fillDemo('moderator@kelana.test', 'Moderator123!')"
                                class="w-full flex items-center justify-between bg-white/80 hover:bg-white border border-transparent hover:border-brand-300 rounded-field px-3 py-2 transition text-left cursor-pointer group shadow-xs">
                            <div>
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 bg-brand-400 text-white rounded text-[10px] font-bold">MOD</span>
                                <span class="text-ink-soft ml-1.5 font-medium group-hover:text-brand-600 transition">moderator@kelana.test</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="text-ink-faint font-mono text-[11px]">Moderator123!</span>
                                <i class="fa-solid fa-arrow-turn-down text-[10px] text-brand-500 opacity-0 group-hover:opacity-100 transition"></i>
                            </div>
                        </button>
                        <button type="button" @click="fillDemo('dimas@kelana.test', 'User12345!')"
                                class="w-full flex items-center justify-between bg-white/80 hover:bg-white border border-transparent hover:border-brand-300 rounded-field px-3 py-2 transition text-left cursor-pointer group shadow-xs">
                            <div>
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 bg-ink-faint text-white rounded text-[10px] font-bold">USER</span>
                                <span class="text-ink-soft ml-1.5 font-medium group-hover:text-brand-600 transition">dimas@kelana.test</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="text-ink-faint font-mono text-[11px]">User12345!</span>
                                <i class="fa-solid fa-arrow-turn-down text-[10px] text-brand-500 opacity-0 group-hover:opacity-100 transition"></i>
                            </div>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <p class="mt-8 text-center text-xs text-ink-faint">
                &copy; <?= date('Y') ?> KELANA &middot; Rencana Liburan Cerdas Berbasis AI
            </p>
        </div>
    </div>

</div>
</body>
</html>
