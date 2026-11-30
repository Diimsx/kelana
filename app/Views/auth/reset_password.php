<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Password Baru — KELANA</title>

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
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>

<body class="h-full font-sans bg-canvas text-ink antialiased">
<div class="min-h-full flex items-center justify-center px-6 py-12 sm:px-12" x-data="{ showPass: false, showConfPass: false }">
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
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <h2 class="font-display text-2xl font-extrabold text-ink">Buat Password Baru</h2>
                <p class="text-xs text-ink-soft mt-1.5 leading-relaxed">
                    Masukkan kode verifikasi 6 digit yang telah dikirim ke email Anda beserta password terbaru.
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

            <form action="<?= url_to('reset-password') ?>" method="POST" class="space-y-4">
                <?= csrf_field() ?>

                <!-- Email -->
                <div>
                    <label for="email" class="block text-xs font-bold text-ink mb-1.5">Alamat Email</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-ink-faint">
                            <i class="fa-solid fa-envelope text-sm"></i>
                        </span>
                        <input type="email" id="email" name="email"
                               value="<?= esc(old('email', $prefillEmail ?? '')) ?>"
                               placeholder="nama@email.com"
                               required
                               class="w-full pl-11 pr-4 py-3 bg-canvas border border-line rounded-field text-ink placeholder:text-ink-faint/60 text-xs
                                      focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition">
                    </div>
                </div>

                <!-- 6-Digit Verification Code -->
                <div>
                    <label for="code" class="block text-xs font-bold text-ink mb-1.5">Kode Verifikasi (6 Digit)</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-ink-faint">
                            <i class="fa-solid fa-hashtag text-sm"></i>
                        </span>
                        <input type="text" id="code" name="code"
                               value="<?= esc(old('code', $prefillCode ?? '')) ?>"
                               placeholder="123456"
                               inputmode="numeric"
                               pattern="\d{6}"
                               maxlength="6"
                               autocomplete="one-time-code"
                               required autofocus
                               class="w-full pl-11 pr-4 py-3 bg-canvas border border-line rounded-field text-ink placeholder:text-ink-faint/60 text-sm font-mono font-bold tracking-[0.25em]
                                      focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition">
                    </div>
                    <p class="text-[11px] text-ink-faint mt-1">Kode berlaku selama 15 menit setelah dikirim ke email Anda.</p>
                </div>

                <!-- New Password -->
                <div>
                    <label for="password" class="block text-xs font-bold text-ink mb-1.5">Password Baru</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-ink-faint">
                            <i class="fa-solid fa-lock text-sm"></i>
                        </span>
                        <input :type="showPass ? 'text' : 'password'" id="password" name="password"
                               placeholder="Minimal 8 karakter"
                               required
                               class="w-full pl-11 pr-12 py-3 bg-canvas border border-line rounded-field text-ink placeholder:text-ink-faint/60 text-xs
                                      focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition">
                        <button type="button" @click="showPass = !showPass"
                                class="absolute right-4 top-1/2 -translate-y-1/2 text-ink-faint hover:text-ink transition">
                            <i class="fa-solid" :class="showPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                        </button>
                    </div>
                    <p class="text-[11px] text-ink-faint mt-1">Min. 8 karakter. Hindari password umum atau bagian dari email Anda.</p>
                </div>

                <!-- Confirm New Password -->
                <div>
                    <label for="password_confirm" class="block text-xs font-bold text-ink mb-1.5">Konfirmasi Password Baru</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-ink-faint">
                            <i class="fa-solid fa-lock text-sm"></i>
                        </span>
                        <input :type="showConfPass ? 'text' : 'password'" id="password_confirm" name="password_confirm"
                               placeholder="Ulangi password baru"
                               required
                               class="w-full pl-11 pr-12 py-3 bg-canvas border border-line rounded-field text-ink placeholder:text-ink-faint/60 text-xs
                                      focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition">
                        <button type="button" @click="showConfPass = !showConfPass"
                                class="absolute right-4 top-1/2 -translate-y-1/2 text-ink-faint hover:text-ink transition">
                            <i class="fa-solid" :class="showConfPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                        </button>
                    </div>
                </div>

                <button type="submit"
                        class="w-full py-3 bg-brand-500 hover:bg-brand-600 text-white font-bold rounded-full shadow-lift
                               hover:shadow-xl transition-all duration-200 flex items-center justify-center gap-2 text-xs">
                    <i class="fa-solid fa-check"></i>
                    Simpan Password Baru
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-line flex items-center justify-between text-xs">
                <a href="<?= url_to('forgot-password') ?>" class="font-semibold text-ink-soft hover:text-brand-600 hover:underline transition">
                    Kirim ulang kode
                </a>
                <a href="<?= url_to('login') ?>" class="font-bold text-brand-600 hover:text-brand-700 hover:underline inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left text-[10px]"></i>
                    Kembali ke Masuk
                </a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
