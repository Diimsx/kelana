<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terjadi Kesalahan | KELANA</title>
    <?= view('partials/head_theme') ?>
</head>
<body class="h-full bg-canvas text-ink flex items-center justify-center antialiased">
    <main class="text-center px-6 py-16 max-w-lg w-full">
        <div class="w-16 h-16 rounded-full bg-brand-600 flex items-center justify-center text-white text-2xl shadow-soft mx-auto mb-6">
            <i class="fa-solid fa-compass" aria-hidden="true"></i>
        </div>
        <h1 class="font-display text-4xl font-extrabold text-brand-700 mb-2">Terjadi Kendala</h1>
        <h2 class="font-display text-xl font-bold text-ink mb-3">Sistem Tidak Dapat Memproses Permintaan</h2>
        <p class="text-sm text-ink-soft leading-relaxed mb-8">
            Maaf, terjadi kesalahan teknis saat memproses permintaan Anda. Silakan coba muat ulang halaman dalam beberapa saat.
        </p>
        <div class="flex flex-wrap items-center justify-center gap-3">
            <a href="<?= site_url('/') ?>" class="min-h-[44px] inline-flex items-center px-6 py-2.5 bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm rounded-full shadow-soft transition">
                Kembali ke Beranda
            </a>
            <button type="button" onclick="location.reload()" class="min-h-[44px] inline-flex items-center px-6 py-2.5 border border-line bg-surface text-ink hover:bg-brand-50 font-semibold text-sm rounded-full transition">
                Muat Ulang
            </button>
        </div>
        <p class="text-xs text-ink-faint mt-12">KELANA &copy; <?= date('Y') ?> - Perencana Liburan Nusantara</p>
    </main>
</body>
</html>
