<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Password Baru - KELANA</title>
    <?= $this->include('partials/head_theme') ?>
    <script defer src="<?= base_url('assets/js/alpine.min.js') ?>"></script>
</head>

<body class="h-full font-sans bg-canvas text-ink antialiased">
<main class="min-h-full flex items-center justify-center px-6 py-12 sm:px-12" x-data="{ showPass: false, showConfPass: false }">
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
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                </div>
                <h1 class="font-display text-2xl font-extrabold text-ink">Buat Password Baru</h1>
                <p class="text-xs text-ink-soft mt-1.5 leading-relaxed">
                    Masukkan kode verifikasi 6 digit yang telah dikirim ke email Anda beserta password terbaru.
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

            <form action="<?= url_to('reset-password') ?>" method="POST" class="space-y-4">
                <?= csrf_field() ?>

                <div>
                    <label for="email" class="block text-xs font-bold text-ink mb-1.5">Alamat Email</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-ink-faint pointer-events-none">
                            <i class="fa-solid fa-envelope text-sm" aria-hidden="true"></i>
                        </span>
                        <input type="email" id="email" name="email"
                               value="<?= esc(old('email', $prefillEmail ?? '')) ?>"
                               placeholder="nama@email.com"
                               required
                               class="w-full pl-11 pr-4 py-3 min-h-[46px] bg-canvas border border-line rounded-field text-ink placeholder:text-ink-faint text-xs
                                      focus:border-brand-600 transition">
                    </div>
                </div>

                <div>
                    <label for="code" class="block text-xs font-bold text-ink mb-1.5">Kode Verifikasi (6 Digit)</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-ink-faint pointer-events-none">
                            <i class="fa-solid fa-hashtag text-sm" aria-hidden="true"></i>
                        </span>
                        <input type="text" id="code" name="code"
                               value="<?= esc(old('code', $prefillCode ?? '')) ?>"
                               placeholder="123456"
                               inputmode="numeric"
                               pattern="\d{6}"
                               maxlength="6"
                               autocomplete="one-time-code"
                               required autofocus
                               class="w-full pl-11 pr-4 py-3 min-h-[46px] bg-canvas border border-line rounded-field text-ink placeholder:text-ink-faint text-sm font-mono font-bold tracking-[0.25em]
                                      focus:border-brand-600 transition">
                    </div>
                    <p class="text-xs text-ink-faint mt-1">Kode berlaku selama 15 menit setelah dikirim ke email Anda.</p>
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-ink mb-1.5">Password Baru</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-ink-faint pointer-events-none">
                            <i class="fa-solid fa-lock text-sm" aria-hidden="true"></i>
                        </span>
                        <input :type="showPass ? 'text' : 'password'" id="password" name="password"
                               placeholder="Minimal 8 karakter"
                               required
                               class="w-full pl-11 pr-12 py-3 min-h-[46px] bg-canvas border border-line rounded-field text-ink placeholder:text-ink-faint text-xs
                                      focus:border-brand-600 transition">
                        <button type="button" @click="showPass = !showPass"
                                :aria-label="showPass ? 'Sembunyikan password baru' : 'Tampilkan password baru'"
                                class="absolute right-1 top-1/2 -translate-y-1/2 w-11 h-11 flex items-center justify-center text-ink-soft hover:text-ink rounded-full transition">
                            <i class="fa-solid" aria-hidden="true" :class="showPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                        </button>
                    </div>
                    <p class="text-xs text-ink-faint mt-1">Min. 8 karakter. Hindari password umum atau bagian dari email Anda.</p>
                </div>

                <div>
                    <label for="password_confirm" class="block text-xs font-bold text-ink mb-1.5">Konfirmasi Password Baru</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-ink-faint pointer-events-none">
                            <i class="fa-solid fa-lock text-sm" aria-hidden="true"></i>
                        </span>
                        <input :type="showConfPass ? 'text' : 'password'" id="password_confirm" name="password_confirm"
                               placeholder="Ulangi password baru"
                               required
                               class="w-full pl-11 pr-12 py-3 min-h-[46px] bg-canvas border border-line rounded-field text-ink placeholder:text-ink-faint text-xs
                                      focus:border-brand-600 transition">
                        <button type="button" @click="showConfPass = !showConfPass"
                                :aria-label="showConfPass ? 'Sembunyikan konfirmasi password' : 'Tampilkan konfirmasi password'"
                                class="absolute right-1 top-1/2 -translate-y-1/2 w-11 h-11 flex items-center justify-center text-ink-soft hover:text-ink rounded-full transition">
                            <i class="fa-solid" aria-hidden="true" :class="showConfPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                        </button>
                    </div>
                </div>

                <button type="submit"
                        class="w-full min-h-[46px] py-3 bg-brand-600 hover:bg-brand-700 text-white font-bold rounded-full shadow-lift
                               transition-all duration-150 flex items-center justify-center gap-2 text-xs">
                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                    <span>Simpan Password Baru</span>
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-line flex items-center justify-between text-xs">
                <a href="<?= url_to('forgot-password') ?>" class="font-semibold text-ink-soft hover:text-brand-700 hover:underline py-2 transition">
                    Kirim ulang kode
                </a>
                <a href="<?= url_to('login') ?>" class="font-bold text-brand-700 hover:text-brand-800 hover:underline inline-flex items-center gap-1.5 py-2">
                    <i class="fa-solid fa-arrow-left text-[10px]" aria-hidden="true"></i>
                    <span>Kembali ke Masuk</span>
                </a>
            </div>
        </div>
    </div>
</main>
</body>
</html>
