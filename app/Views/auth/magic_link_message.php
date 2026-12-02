<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Periksa Email Anda - KELANA</title>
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

        <div class="bg-surface rounded-card border border-line p-8 shadow-soft text-center">
            <div class="w-16 h-16 rounded-full bg-success-50 text-success-500 flex items-center justify-center mx-auto mb-4 text-2xl border border-green-200">
                <i class="fa-solid fa-envelope-circle-check" aria-hidden="true"></i>
            </div>
            <h1 class="font-display text-2xl font-extrabold text-ink">Periksa Kotak Masuk Anda</h1>
            <p class="text-xs text-ink-soft mt-2 leading-relaxed">
                Kami telah mengirimkan tautan masuk rahasia (Magic Link) ke email Anda. Klik tautan di email tersebut untuk masuk ke akun Kelana Anda.
            </p>

            <div class="mt-6 pt-5 border-t border-line">
                <a href="<?= url_to('login') ?>" class="inline-flex items-center gap-1.5 min-h-[44px] px-6 py-2.5 rounded-full bg-canvas hover:bg-brand-50 border border-line text-xs font-bold text-ink transition">
                    <i class="fa-solid fa-arrow-left text-[10px]" aria-hidden="true"></i>
                    <span>Kembali ke Halaman Masuk</span>
                </a>
            </div>
        </div>
    </div>
</main>
</body>
</html>
