<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="space-y-8">
    <!-- Welcome Header & Stats in Warm Terracotta/Orange/Ink Gradient -->
    <div class="bg-gradient-to-r from-brand-700 via-brand-600 to-amber-600 rounded-card p-6 sm:p-10 text-white shadow-lift relative overflow-hidden">
        <div class="absolute -right-10 -bottom-10 w-72 h-72 bg-white/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
            <div class="space-y-1">
                <p class="text-brand-200 text-xs font-bold uppercase tracking-widest">Selamat Datang Kembali</p>
                <h1 class="font-display font-extrabold text-2xl sm:text-4xl tracking-tight text-white">
                    <?= esc($profile['display_name'] ?? auth()->user()->username) ?>
                </h1>
                <p class="text-white/80 text-xs sm:text-sm max-w-xl pt-0.5">
                    <?= esc($profile['bio'] ?? 'Siap menjelajah destinasi impian berikutnya bersama KELANA?') ?>
                </p>
            </div>

            <div class="flex items-center gap-3">
                <a href="<?= site_url('/trips/new') ?>" 
                   class="px-6 py-3.5 bg-surface text-brand-700 hover:bg-brand-50 font-bold text-xs rounded-full shadow-lift transition transform hover:-translate-y-0.5 flex items-center gap-2">
                    <i class="fa-solid fa-plus text-xs"></i> 
                    <span>Buat Itinerary Baru</span>
                </a>
            </div>
        </div>

        <!-- Quota & System Stats Badges -->
        <div class="mt-8 pt-6 border-t border-white/20 grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
            <div>
                <p class="text-brand-200 font-medium">Sisa Kuota Hari Ini</p>
                <p class="font-display font-extrabold text-2xl text-white mt-0.5">
                    <?= $quotaStatus['remaining'] ?> <span class="text-xs font-normal text-brand-200">/ <?= $quotaStatus['quota_limit'] ?></span>
                </p>
            </div>
            <div>
                <p class="text-brand-200 font-medium">Reset Kuota</p>
                <p class="font-display font-extrabold text-2xl text-white mt-0.5"><?= $quotaStatus['resets_at'] ?></p>
            </div>
            <div>
                <p class="text-brand-200 font-medium">Mode Penyedia AI</p>
                <p class="font-display font-extrabold text-2xl text-white mt-0.5 uppercase flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full <?= $llmMode === 'gemini' ? 'bg-emerald-400' : 'bg-amber-300' ?>"></span>
                    <span><?= esc($llmMode) ?></span>
                </p>
            </div>
            <div>
                <p class="text-brand-200 font-medium">Total Rencana Liburan</p>
                <p class="font-display font-extrabold text-2xl text-white mt-0.5"><?= $totalTrips ?></p>
            </div>
        </div>
    </div>

    <!-- Recent Trips Grid -->
    <div class="space-y-4">
        <div class="flex justify-between items-center">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-brand-600">Rencana Terakhir</span>
                <h2 class="font-display font-extrabold text-xl text-ink mt-0.5">Liburan Terbaru Anda</h2>
            </div>
            <a href="<?= site_url('/trips') ?>" class="text-xs font-bold text-brand-600 hover:text-brand-700 hover:underline">
                Lihat Semua Riwayat &rarr;
            </a>
        </div>

        <?php if (empty($recentTrips)): ?>
            <div class="bg-surface rounded-card p-12 text-center border border-dashed border-line space-y-3">
                <div class="w-14 h-14 bg-brand-50 text-brand-500 rounded-full flex items-center justify-center mx-auto text-2xl shadow-sm">
                    <i class="fa-solid fa-compass"></i>
                </div>
                <h3 class="font-display font-bold text-lg text-ink">Belum Ada Rencana Liburan</h3>
                <p class="text-xs text-ink-soft max-w-md mx-auto">Mulai isi wizard sederhana kami untuk mendapatkan itinerary lengkap dan terhitung biayanya dalam sekejap.</p>
                <div class="pt-2">
                    <a href="<?= site_url('/trips/new') ?>" class="inline-flex items-center gap-2 px-6 py-3 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-lift transition">
                        <i class="fa-solid fa-wand-magic-sparkles text-xs"></i> 
                        <span>Mulai Buat Rencana</span>
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($recentTrips as $trip): ?>
                    <?php
                        $photoUrl = \Config\Destinations::getPhoto($trip['destination']);
                        $isDone = ($trip['status'] === 'done');
                    ?>
                    <div class="bg-surface rounded-card border border-line overflow-hidden shadow-soft hover:shadow-lift hover:-translate-y-1 transition duration-300 flex flex-col justify-between">
                        <div>
                            <!-- Destination Photo Header Preview -->
                            <div class="relative aspect-[16/10] overflow-hidden bg-gradient-to-tr from-brand-900 to-ink">
                                <?php if (! empty($photoUrl)): ?>
                                    <img src="<?= esc($photoUrl) ?>" alt="<?= esc($trip['destination']) ?>" 
                                         class="w-full h-full object-cover">
                                <?php endif; ?>
                                <div class="absolute inset-0 bg-gradient-to-t from-brand-900/90 via-brand-900/30 to-transparent"></div>

                                <div class="absolute top-3 left-3">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase shadow-sm
                                        <?= $isDone ? 'bg-success-50 text-success-500' : 'bg-warning-50 text-warning-500 animate-pulse' ?>">
                                        <?= esc(ucfirst($trip['status'])) ?>
                                    </span>
                                </div>

                                <div class="absolute bottom-3 inset-x-3 text-white">
                                    <h3 class="font-display font-extrabold text-xl leading-tight truncate">
                                        <?= esc($trip['destination']) ?>
                                    </h3>
                                    <p class="text-[11px] text-white/80 mt-0.5">
                                        <?= esc($trip['start_date']) ?> s/d <?= esc($trip['end_date']) ?>
                                    </p>
                                </div>
                            </div>

                            <!-- Meta -->
                            <div class="p-5 space-y-2 text-xs text-ink-soft">
                                <div class="flex justify-between items-center py-1 border-b border-line/60">
                                    <span>Peserta:</span>
                                    <span class="font-bold text-ink"><?= esc($trip['people_count']) ?> Orang</span>
                                </div>
                                <div class="flex justify-between items-center py-1">
                                    <span>Anggaran:</span>
                                    <span class="font-bold text-brand-600"><?= esc($trip['currency']) ?> <?= number_format((float)$trip['budget'], 0, ',', '.') ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="p-5 pt-0">
                            <div class="pt-3 border-t border-line">
                                <?php if ($isDone): ?>
                                    <a href="<?= site_url('/trips/' . $trip['id']) ?>" 
                                       class="block py-2 text-center bg-brand-50 hover:bg-brand-500 hover:text-white text-brand-700 font-bold text-xs rounded-full transition">
                                        Buka Detail Rencana &rarr;
                                    </a>
                                <?php else: ?>
                                    <a href="<?= site_url('/trips/' . $trip['id'] . '/loading') ?>" 
                                       class="block py-2 text-center bg-warning-50 hover:bg-warning-500 hover:text-white text-warning-500 font-bold text-xs rounded-full transition">
                                        Lihat Status Proses &rarr;
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
