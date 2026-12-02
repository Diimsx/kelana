<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - KELANA</title>
    <?= $this->include('partials/head_theme') ?>
    <script defer src="<?= base_url('assets/js/alpine.min.js') ?>"></script>
</head>

<body class="h-full font-sans bg-canvas text-ink antialiased">
<main class="min-h-full flex" x-data="{ showPass: false, showConfPass: false }">

    <div class="hidden lg:flex lg:w-1/2 xl:w-[55%] relative overflow-hidden">
        <img src="<?= base_url('img/destinations/labuan-bajo.jpg') ?>"
             alt="Pulau Padar, Labuan Bajo"
             width="720" height="480"
             fetchpriority="high"
             class="absolute inset-0 w-full h-full object-cover">

        <div class="absolute inset-0 bg-gradient-to-t from-[#1a0f09]/92 via-brand-900/55 to-brand-900/35"></div>

        <div class="relative z-10 flex flex-col justify-between p-10 xl:p-14 w-full">
            <a href="<?= site_url('/') ?>" class="inline-flex items-center gap-3 self-start">
                <span class="w-11 h-11 rounded-full bg-brand-600 flex items-center justify-center border border-white/25 text-white shadow-soft">
                    <i class="fa-solid fa-compass text-lg" aria-hidden="true"></i>
                </span>
                <span class="font-display text-2xl font-bold text-white tracking-tight">KELANA</span>
            </a>

            <div class="max-w-md space-y-4">
                <h1 class="font-display text-4xl xl:text-5xl font-extrabold text-white leading-tight">
                    Mulai Petualangan <br>
                    <span class="text-brand-300">Tak Terlupakan</span>
                </h1>
                <p class="text-orange-50 text-base xl:text-lg leading-relaxed">
                    Susun perjalanan Indonesia Anda dengan jadwal per jam, daftar bawaan otomatis, dan perhitungan biaya yang rapi.
                </p>
            </div>

            <div class="grid grid-cols-2 gap-3 text-white text-sm max-w-md">
                <div class="flex items-center gap-2.5 bg-[#1a0f09]/65 px-3.5 py-2.5 rounded-xl border border-white/15">
                    <i class="fa-solid fa-route text-brand-300" aria-hidden="true"></i>
                    <span class="font-medium">Itinerary per jam</span>
                </div>
                <div class="flex items-center gap-2.5 bg-[#1a0f09]/65 px-3.5 py-2.5 rounded-xl border border-white/15">
                    <i class="fa-solid fa-suitcase-rolling text-brand-300" aria-hidden="true"></i>
                    <span class="font-medium">Packing list cerdas</span>
                </div>
                <div class="flex items-center gap-2.5 bg-[#1a0f09]/65 px-3.5 py-2.5 rounded-xl border border-white/15">
                    <i class="fa-solid fa-wallet text-brand-300" aria-hidden="true"></i>
                    <span class="font-medium">Budget terhitung</span>
                </div>
                <div class="flex items-center gap-2.5 bg-[#1a0f09]/65 px-3.5 py-2.5 rounded-xl border border-white/15">
                    <i class="fa-solid fa-shield-halved text-brand-300" aria-hidden="true"></i>
                    <span class="font-medium">Rencana cadangan</span>
                </div>
            </div>
        </div>
    </div>

    <div class="flex-1 flex items-center justify-center px-6 py-10 sm:px-12 lg:px-16 xl:px-20">
        <div class="w-full max-w-md">
            <div class="lg:hidden flex items-center gap-3 mb-8 justify-center">
                <span class="w-11 h-11 rounded-full bg-brand-600 flex items-center justify-center text-white shadow-soft">
                    <i class="fa-solid fa-compass text-lg" aria-hidden="true"></i>
                </span>
                <span class="font-display text-2xl font-bold text-ink tracking-tight">KELANA</span>
            </div>

            <div class="mb-7">
                <h1 class="lg:hidden font-display text-3xl font-extrabold text-ink">Buat Akun Baru</h1>
                <h2 class="hidden lg:block font-display text-3xl font-extrabold text-ink">Buat Akun Baru</h2>
                <p class="text-ink-soft mt-1.5 text-sm">Daftar gratis dan mulai buat itinerary perjalanan Anda.</p>
            </div>

            <?php if (session('error')): ?>
            <div role="alert" class="mb-5 bg-danger-50 border border-red-200 text-danger-500 rounded-field px-4 py-3 text-sm flex items-start gap-2">
                <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0" aria-hidden="true"></i>
                <span><?= esc(session('error')) ?></span>
            </div>
            <?php endif; ?>

            <?php if (session('errors') && is_array(session('errors'))): ?>
            <div role="alert" class="mb-5 bg-danger-50 border border-red-200 text-danger-500 rounded-field px-4 py-3 text-sm space-y-1">
                <?php foreach (session('errors') as $err): ?>
                <p class="flex items-start gap-2">
                    <i class="fa-solid fa-circle-exclamation mt-0.5 shrink-0" aria-hidden="true"></i>
                    <span><?= esc($err) ?></span>
                </p>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form action="<?= url_to('register') ?>" method="POST" class="space-y-4">
                <?= csrf_field() ?>

                <div>
                    <label for="username" class="block text-sm font-semibold text-ink mb-1.5">Nama Pengguna (Username)</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-ink-faint pointer-events-none">
                            <i class="fa-solid fa-user text-sm" aria-hidden="true"></i>
                        </span>
                        <input type="text" id="username" name="username"
                               value="<?= esc(old('username')) ?>"
                               placeholder="Nama atau panggilan Anda"
                               required autofocus
                               class="w-full pl-11 pr-4 py-3 min-h-[46px] bg-surface border border-line rounded-field text-ink placeholder:text-ink-faint
                                      focus:border-brand-600 transition">
                    </div>
                    <p class="text-xs text-ink-faint mt-1">Minimal 2 karakter.</p>
                </div>

                <div>
                    <label for="email" class="block text-sm font-semibold text-ink mb-1.5">Email</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-ink-faint pointer-events-none">
                            <i class="fa-solid fa-envelope text-sm" aria-hidden="true"></i>
                        </span>
                        <input type="email" id="email" name="email"
                               value="<?= esc(old('email')) ?>"
                               placeholder="nama@email.com"
                               required
                               class="w-full pl-11 pr-4 py-3 min-h-[46px] bg-surface border border-line rounded-field text-ink placeholder:text-ink-faint
                                      focus:border-brand-600 transition">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-ink mb-1.5">Password</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-ink-faint pointer-events-none">
                            <i class="fa-solid fa-lock text-sm" aria-hidden="true"></i>
                        </span>
                        <input :type="showPass ? 'text' : 'password'" id="password" name="password"
                               value="<?= esc(old('password')) ?>"
                               placeholder="Minimal 8 karakter"
                               required
                               class="w-full pl-11 pr-12 py-3 min-h-[46px] bg-surface border border-line rounded-field text-ink placeholder:text-ink-faint
                                      focus:border-brand-600 transition">
                        <button type="button" @click="showPass = !showPass"
                                :aria-label="showPass ? 'Sembunyikan password' : 'Tampilkan password'"
                                class="absolute right-1 top-1/2 -translate-y-1/2 w-11 h-11 flex items-center justify-center text-ink-soft hover:text-ink rounded-full transition">
                            <i class="fa-solid" aria-hidden="true" :class="showPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                        </button>
                    </div>
                    <p class="text-xs text-ink-faint mt-1">Min. 8 karakter. Hindari kombinasi umum seperti 12345678.</p>
                </div>

                <div>
                    <label for="password_confirm" class="block text-sm font-semibold text-ink mb-1.5">Konfirmasi Password</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-ink-faint pointer-events-none">
                            <i class="fa-solid fa-lock text-sm" aria-hidden="true"></i>
                        </span>
                        <input :type="showConfPass ? 'text' : 'password'" id="password_confirm" name="password_confirm"
                               value="<?= esc(old('password_confirm')) ?>"
                               placeholder="Ulangi password"
                               required
                               class="w-full pl-11 pr-12 py-3 min-h-[46px] bg-surface border border-line rounded-field text-ink placeholder:text-ink-faint
                                      focus:border-brand-600 transition">
                        <button type="button" @click="showConfPass = !showConfPass"
                                :aria-label="showConfPass ? 'Sembunyikan konfirmasi password' : 'Tampilkan konfirmasi password'"
                                class="absolute right-1 top-1/2 -translate-y-1/2 w-11 h-11 flex items-center justify-center text-ink-soft hover:text-ink rounded-full transition">
                            <i class="fa-solid" aria-hidden="true" :class="showConfPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                        </button>
                    </div>
                </div>

                <p class="text-xs text-ink-soft leading-relaxed">
                    Dengan mendaftar, Anda menyetujui
                    <a href="<?= site_url('/terms') ?>" class="text-brand-700 font-semibold hover:underline">Syarat &amp; Ketentuan</a> dan
                    <a href="<?= site_url('/privacy') ?>" class="text-brand-700 font-semibold hover:underline">Kebijakan Privasi</a> kami.
                </p>

                <button type="submit"
                        class="w-full min-h-[48px] py-3 bg-brand-600 hover:bg-brand-700 text-white font-bold rounded-full shadow-lift
                               transition-all duration-150 flex items-center justify-center gap-2 text-sm">
                    <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                    <span>Daftar Sekarang</span>
                </button>
            </form>

            <div class="my-6 flex items-center gap-3">
                <div class="flex-1 h-px bg-line"></div>
                <span class="text-xs text-ink-faint font-semibold uppercase tracking-wide">atau daftar dengan</span>
                <div class="flex-1 h-px bg-line"></div>
            </div>

            <a href="<?= site_url('/auth/google') ?>"
               class="w-full min-h-[46px] py-3 px-4 bg-surface hover:bg-brand-50 text-ink font-bold rounded-full border border-line shadow-soft transition flex items-center justify-center gap-3 text-sm mb-6">
                <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                    <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.1-6.72-4.93H1.25v3.15C3.26 21.36 7.33 24 12 24Z"/>
                    <path fill="#FBBC05" d="M5.28 14.27c-.25-.72-.38-1.49-.38-2.27s.13-1.55.38-2.27V6.58H1.25C.45 8.18 0 9.98 0 12s.45 3.82 1.25 5.42l4.03-3.15Z"/>
                    <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.33 0 3.26 2.64 1.25 6.58l4.03 3.15c.95-2.83 3.6-4.98 6.72-4.98Z"/>
                </svg>
                <span>Daftar dengan Google</span>
            </a>

            <p class="text-center text-ink-soft text-sm">
                Sudah punya akun?
                <a href="<?= url_to('login') ?>" class="text-brand-700 hover:text-brand-800 font-bold hover:underline py-1 transition">
                    Masuk di Sini
                </a>
            </p>

            <p class="mt-8 text-center text-xs text-ink-faint">
                &copy; <?= date('Y') ?> KELANA &middot; Perencana Liburan Nusantara
            </p>
        </div>
    </div>

</main>
</body>
</html>
