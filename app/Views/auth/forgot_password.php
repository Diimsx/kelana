<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - KELANA</title>
    <?= $this->include('partials/head_theme') ?>
</head>

<body class="h-full font-sans bg-canvas text-ink antialiased">
<main class="min-h-full flex items-center justify-center px-6 py-12 sm:px-12">
    <div class="w-full max-w-md">
        <a href="<?= site_url('/') ?>" class="flex items-center gap-3 mb-8 justify-center">
            <span class="w-11 h-11 rounded-full bg-brand-600 flex items-center justify-center text-white shadow-soft">
                <i class="fa-solid fa-compass text-lg" aria-hidden="true"></i>
            </span>
            <span class="font-display text-2xl font-bold text-ink tracking-tight">KELANA</span>
        </a>

        <div class="bg-surface rounded-card border border-line p-8 shadow-soft">
            <div class="text-center mb-6">
                <div class="w-12 h-12 rounded-full bg-brand-50 text-brand-700 flex items-center justify-center mx-auto mb-3 text-xl">
                    <i class="fa-solid fa-key" aria-hidden="true"></i>
                </div>
                <h1 class="font-display text-2xl font-extrabold text-ink">Lupa Password?</h1>
                <p class="text-xs text-ink-soft mt-1.5 leading-relaxed">
                    Masukkan alamat email yang terdaftar untuk menerima kode verifikasi reset password Anda.
                </p>
            </div>

            <?php if (session('message')): ?>
            <div role="status" class="mb-5 bg-success-50 border border-green-200 text-success-500 rounded-field px-4 py-3 text-xs flex items-start gap-2">
                <i class="fa-solid fa-circle-check mt-0.5 shrink-0" aria-hidden="true"></i>
                <span><?= esc(session('message')) ?></span>
            </div>
            <?php endif; ?>

            <?php if (session('error')): ?>
            <div role="alert" class="mb-5 bg-danger-50 border border-red-200 text-danger-500 rounded-field px-4 py-3 text-xs flex items-start gap-2">
                <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0" aria-hidden="true"></i>
                <span><?= esc(session('error')) ?></span>
            </div>
            <?php endif; ?>

            <?php if (session('errors') && is_array(session('errors'))): ?>
            <div role="alert" class="mb-5 bg-danger-50 border border-red-200 text-danger-500 rounded-field px-4 py-3 text-xs space-y-1">
                <?php foreach (session('errors') as $err): ?>
                <p class="flex items-start gap-2">
                    <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0" aria-hidden="true"></i>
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
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-ink-faint pointer-events-none">
                            <i class="fa-solid fa-envelope text-sm" aria-hidden="true"></i>
                        </span>
                        <input type="email" id="email" name="email"
                               value="<?= esc(old('email', '')) ?>"
                               placeholder="nama@email.com"
                               required autofocus
                               class="w-full pl-11 pr-4 py-3 min-h-[46px] bg-canvas border border-line rounded-field text-ink placeholder:text-ink-faint text-xs
                                      focus:border-brand-600 transition">
                    </div>
                </div>

                <button type="submit"
                        class="w-full min-h-[46px] py-3 bg-brand-600 hover:bg-brand-700 text-white font-bold rounded-full shadow-lift
                               transition-all duration-150 flex items-center justify-center gap-2 text-xs">
                    <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                    <span>Kirim Kode Reset Password</span>
                </button>
            </form>

            <div class="mt-4 text-center">
                <a href="<?= url_to('reset-password') ?>" class="inline-block py-2 text-xs font-semibold text-ink-soft hover:text-brand-700 hover:underline transition">
                    Sudah punya kode reset? Masukkan di sini
                </a>
            </div>

            <div class="my-4 flex items-center gap-3">
                <div class="flex-1 h-px bg-line"></div>
                <span class="text-xs text-ink-faint font-semibold uppercase tracking-wide">atau masuk instan</span>
                <div class="flex-1 h-px bg-line"></div>
            </div>

            <a href="<?= site_url('/auth/google') ?>"
               class="w-full min-h-[44px] py-2.5 px-4 bg-surface hover:bg-canvas text-ink font-bold rounded-full border border-line shadow-soft transition flex items-center justify-center gap-2.5 text-xs">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                    <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.1-6.72-4.93H1.25v3.15C3.26 21.36 7.33 24 12 24Z"/>
                    <path fill="#FBBC05" d="M5.28 14.27c-.25-.72-.38-1.49-.38-2.27s.13-1.55.38-2.27V6.58H1.25C.45 8.18 0 9.98 0 12s.45 3.82 1.25 5.42l4.03-3.15Z"/>
                    <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.33 0 3.26 2.64 1.25 6.58l4.03 3.15c.95-2.83 3.6-4.98 6.72-4.98Z"/>
                </svg>
                <span>Lanjutkan dengan Google</span>
            </a>

            <div class="mt-6 pt-5 border-t border-line text-center">
                <a href="<?= url_to('login') ?>" class="text-xs font-bold text-brand-700 hover:text-brand-800 hover:underline inline-flex items-center gap-1.5 py-2">
                    <i class="fa-solid fa-arrow-left text-[10px]" aria-hidden="true"></i>
                    <span>Kembali ke Halaman Masuk</span>
                </a>
            </div>
        </div>
    </div>
</main>
</body>
</html>
