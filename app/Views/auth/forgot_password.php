<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password — KELANA</title>

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600..800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">

    <!-- Font Awesome -->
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
                    }
                }
            }
        }
    </script>
</head>

<body class="h-full font-sans bg-canvas text-ink antialiased">
<div class="min-h-full flex items-center justify-center px-6 py-12 sm:px-12">
    <div class="w-full max-w-md">
        <!-- Logo -->
        <div class="flex items-center gap-3 mb-8 justify-center">
            <div class="w-11 h-11 rounded-full bg-brand-500 flex items-center justify-center text-white shadow-soft">
                <i class="fa-solid fa-compass text-lg"></i>
            </div>
            <span class="font-display text-2xl font-bold text-ink tracking-tight">KELANA</span>
        </div>

        <!-- Card Container -->
        <div class="bg-surface rounded-card border border-line p-8 shadow-soft">
            <div class="text-center mb-6">
                <div class="w-12 h-12 rounded-full bg-brand-50 text-brand-600 flex items-center justify-center mx-auto mb-3 text-xl">
                    <i class="fa-solid fa-key"></i>
                </div>
                <h2 class="font-display text-2xl font-extrabold text-ink">Lupa Password?</h2>
                <p class="text-xs text-ink-soft mt-1.5 leading-relaxed">
                    Masukkan alamat email yang terdaftar untuk menerima kode verifikasi reset password Anda.
                </p>
            </div>

            <!-- Success Message -->
            <?php if (session('message')): ?>
            <div class="mb-5 bg-success-50 border border-green-200 text-success-500 rounded-field px-4 py-3 text-xs flex items-start gap-2">
                <i class="fa-solid fa-circle-check mt-0.5"></i>
                <span><?= esc(session('message')) ?></span>
            </div>
            <?php endif; ?>

            <!-- Error Messages -->
            <?php if (session('error')): ?>
            <div class="mb-5 bg-danger-50 border border-red-200 text-danger-500 rounded-field px-4 py-3 text-xs flex items-start gap-2">
                <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                <span><?= esc(session('error')) ?></span>
            </div>
            <?php endif; ?>

            <?php if (session('errors') && is_array(session('errors'))): ?>
            <div class="mb-5 bg-danger-50 border border-red-200 text-danger-500 rounded-field px-4 py-3 text-xs space-y-1">
                <?php foreach (session('errors') as $err): ?>
                <p class="flex items-start gap-2">
                    <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                    <span><?= esc($err) ?></span>
                </p>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form action="<?= url_to('forgot-password') ?>" method="POST" class="space-y-4">
                <?= csrf_field() ?>

                <div>
                    <label for="email" class="block text-xs font-bold text-ink mb-1.5">Alamat Email Terdaftar</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-ink-faint">
                            <i class="fa-solid fa-envelope text-sm"></i>
                        </span>
                        <input type="email" id="email" name="email"
                               value="<?= esc(old('email', '')) ?>"
                               placeholder="nama@email.com"
                               required autofocus
                               class="w-full pl-11 pr-4 py-3 bg-canvas border border-line rounded-field text-ink placeholder:text-ink-faint/60 text-xs
                                      focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition">
                    </div>
                </div>

                <button type="submit"
                        class="w-full py-3 bg-brand-500 hover:bg-brand-600 text-white font-bold rounded-full shadow-lift
                               hover:shadow-xl transition-all duration-200 flex items-center justify-center gap-2 text-xs">
                    <i class="fa-solid fa-paper-plane"></i>
                    Kirim Kode Reset Password
                </button>
            </form>

            <div class="mt-4 text-center">
                <a href="<?= url_to('reset-password') ?>" class="text-[11px] font-semibold text-ink-soft hover:text-brand-600 hover:underline transition">
                    Sudah punya kode reset? Masukkan di sini
                </a>
            </div>

            <!-- Divider -->
            <div class="my-5 flex items-center gap-3">
                <div class="flex-1 h-px bg-line"></div>
                <span class="text-[11px] text-ink-faint font-medium uppercase tracking-wide">atau masuk instan</span>
                <div class="flex-1 h-px bg-line"></div>
            </div>

            <!-- Google Sign-In Fallback -->
            <a href="<?= site_url('/auth/google') ?>"
               class="w-full py-2.5 px-4 bg-white hover:bg-canvas text-ink font-bold rounded-full border border-line shadow-soft transition flex items-center justify-center gap-2.5 text-xs">
                <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24">
                    <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                    <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.1-6.72-4.93H1.25v3.15C3.26 21.36 7.33 24 12 24Z"/>
                    <path fill="#FBBC05" d="M5.28 14.27c-.25-.72-.38-1.49-.38-2.27s.13-1.55.38-2.27V6.58H1.25C.45 8.18 0 9.98 0 12s.45 3.82 1.25 5.42l4.03-3.15Z"/>
                    <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.33 0 3.26 2.64 1.25 6.58l4.03 3.15c.95-2.83 3.6-4.98 6.72-4.98Z"/>
                </svg>
                <span>Lanjutkan dengan Google</span>
            </a>

            <div class="mt-6 pt-5 border-t border-line text-center">
                <a href="<?= url_to('login') ?>" class="text-xs font-bold text-brand-600 hover:text-brand-700 hover:underline inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left text-[10px]"></i>
                    Kembali ke Halaman Masuk
                </a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
