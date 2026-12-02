<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>400 - Permintaan Tidak Valid | KELANA</title>
    <?= view('partials/head_theme') ?>
</head>
<body class="h-full bg-canvas text-ink flex items-center justify-center antialiased">
    <main class="text-center px-6 py-16 max-w-lg w-full">
        <div class="w-16 h-16 rounded-full bg-brand-600 flex items-center justify-center text-white text-2xl shadow-soft mx-auto mb-6">
            <i class="fa-solid fa-compass" aria-hidden="true"></i>
        </div>
        <h1 class="font-display text-6xl font-extrabold text-brand-700 mb-2 tabular-nums">400</h1>
        <h2 class="font-display text-xl font-bold text-ink mb-3">Permintaan Tidak Valid</h2>
        <p class="text-sm text-ink-soft leading-relaxed mb-8">
            Permintaan yang Anda kirim tidak dapat diproses. Silakan periksa kembali data yang dikirim.
            <?php if (ENVIRONMENT !== 'production' && ! empty($message)): ?>
                <br><span class="text-xs text-ink-faint mt-2 block"><?= esc($message) ?></span>
            <?php endif; ?>
        </p>
        <div class="flex flex-wrap items-center justify-center gap-3">
            <a href="<?= site_url('/') ?>" class="min-h-[44px] inline-flex items-center px-6 py-2.5 bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm rounded-full shadow-soft transition">
                Kembali ke Beranda
            </a>
            <button type="button" onclick="history.back()" class="min-h-[44px] inline-flex items-center px-6 py-2.5 border border-line bg-surface text-ink hover:bg-brand-50 font-semibold text-sm rounded-full transition">
                Kembali
            </button>
        </div>
        <p class="text-xs text-ink-faint mt-12">KELANA &copy; <?= date('Y') ?> - Perencana Liburan Nusantara</p>
    </main>
</body>
</html>
