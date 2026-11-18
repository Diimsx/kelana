<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>400 - Permintaan Tidak Valid | KELANA</title>
    <script src="<?= base_url('assets/js/tailwind.js') ?>"></script>
</head>
<body class="h-full bg-slate-50 flex items-center justify-center">
    <div class="text-center px-6 py-16 max-w-lg">
        <div class="w-20 h-20 rounded-2xl bg-gradient-to-tr from-sky-600 to-indigo-600 flex items-center justify-center text-white font-black text-3xl shadow-lg mx-auto mb-6">K</div>
        <h1 class="text-7xl font-black text-slate-300 mb-2">400</h1>
        <h2 class="text-xl font-bold text-slate-700 mb-3">Permintaan Tidak Valid</h2>
        <p class="text-sm text-slate-500 leading-relaxed mb-8">
            Permintaan yang Anda kirim tidak dapat diproses. Silakan periksa kembali data yang dikirim.
            <?php if (ENVIRONMENT !== 'production' && ! empty($message)): ?>
                <br><span class="text-xs text-slate-400 mt-2 block"><?= esc($message) ?></span>
            <?php endif; ?>
        </p>
        <div class="flex items-center justify-center gap-3">
            <a href="<?= site_url('/') ?>" class="px-6 py-2.5 bg-sky-600 hover:bg-sky-700 text-white font-bold text-sm rounded-xl shadow-sm transition">
                Kembali ke Beranda
            </a>
            <button onclick="history.back()" class="px-6 py-2.5 border border-slate-300 text-slate-600 hover:bg-slate-100 font-semibold text-sm rounded-xl transition">
                Kembali
            </button>
        </div>
        <p class="text-[10px] text-slate-400 mt-12">KELANA &copy; <?= date('Y') ?> — Sistem Perencana Liburan Cerdas</p>
    </div>
</body>
</html>
