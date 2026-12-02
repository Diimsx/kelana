<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="space-y-8">
    <section class="bg-gradient-to-br from-brand-800 via-brand-700 to-[#7c2d12] rounded-card p-6 sm:p-10 text-white shadow-lift relative overflow-hidden">
        <div class="relative z-10 flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
            <div class="space-y-1.5">
                <p class="text-orange-100 text-xs font-bold uppercase tracking-widest">Selamat Datang Kembali</p>
                <h1 class="font-display font-extrabold text-2xl sm:text-4xl tracking-tight text-white">
                    <?= esc($profile['display_name'] ?? auth()->user()->username) ?>
                </h1>
                <p class="text-orange-50 text-xs sm:text-sm max-w-xl pt-0.5">
                    <?= esc($profile['bio'] ?? 'Siap menjelajah destinasi impian berikutnya bersama KELANA.') ?>
                </p>
            </div>

            <div class="flex items-center gap-3 w-full md:w-auto">
                <a href="<?= site_url('/trips/new') ?>"
                   class="w-full md:w-auto min-h-[46px] px-6 py-3 bg-surface text-brand-700 hover:bg-brand-50 font-bold text-xs rounded-full shadow-soft transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                    <span>Buat Itinerary Baru</span>
                </a>
            </div>
        </div>

        <div class="mt-8 pt-6 border-t border-white/20 grid grid-cols-2 sm:grid-cols-4 gap-5 text-xs">
            <div>
                <p class="text-orange-100 font-medium">Sisa Kuota Hari Ini</p>
                <p class="font-display font-extrabold text-2xl text-white mt-0.5 tabular-nums">
                    <?= $quotaStatus['remaining'] ?> <span class="text-xs font-normal text-orange-100">/ <?= $quotaStatus['quota_limit'] ?></span>
                </p>
            </div>
            <div>
                <p class="text-orange-100 font-medium">Reset Kuota</p>
                <p class="font-display font-extrabold text-2xl text-white mt-0.5 tabular-nums"><?= esc($quotaStatus['resets_at']) ?></p>
            </div>
            <div>
                <p class="text-orange-100 font-medium">Mode Penyedia AI</p>
                <p class="font-display font-extrabold text-2xl text-white mt-0.5 uppercase flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full <?= $llmMode === 'gemini' ? 'bg-emerald-300' : 'bg-amber-300' ?>" aria-hidden="true"></span>
                    <span><?= esc($llmMode) ?></span>
                </p>
            </div>
            <div>
                <p class="text-orange-100 font-medium">Total Rencana Liburan</p>
                <p class="font-display font-extrabold text-2xl text-white mt-0.5 tabular-nums"><?= $totalTrips ?></p>
            </div>
        </div>
    </section>

    <section class="space-y-4">
        <div class="flex justify-between items-center gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-brand-700">Rencana Terakhir</p>
                <h2 class="font-display font-extrabold text-xl text-ink mt-0.5">Liburan Terbaru Anda</h2>
            </div>
            <a href="<?= site_url('/trips') ?>" class="min-h-[44px] inline-flex items-center text-xs font-bold text-brand-700 hover:text-brand-800 hover:underline px-2">
                Lihat Semua Riwayat
            </a>
        </div>

        <?php if (empty($recentTrips)): ?>
            <div class="bg-surface rounded-card p-10 sm:p-12 text-center border border-dashed border-line space-y-3">
                <div class="w-14 h-14 bg-brand-50 text-brand-600 rounded-full flex items-center justify-center mx-auto text-2xl">
                    <i class="fa-solid fa-compass" aria-hidden="true"></i>
                </div>
                <h3 class="font-display font-bold text-lg text-ink">Belum Ada Rencana Liburan</h3>
                <p class="text-xs text-ink-soft max-w-md mx-auto leading-relaxed">Isi formulir perencana perjalanan untuk mendapatkan jadwal per jam, daftar bawaan, dan estimasi anggaran terhitung otomatis.</p>
                <div class="pt-2">
                    <a href="<?= site_url('/trips/new') ?>" class="inline-flex items-center justify-center gap-2 min-h-[46px] px-6 py-3 bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs rounded-full shadow-lift transition">
                        <i class="fa-solid fa-route text-xs" aria-hidden="true"></i>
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
                    <article class="bg-surface rounded-card border border-line overflow-hidden shadow-soft hover:shadow-lift hover:-translate-y-1 transition duration-200 flex flex-col justify-between">
                        <div>
                            <div class="relative aspect-[16/10] overflow-hidden bg-brand-900">
                                <?php if (! empty($photoUrl)): ?>
                                    <img src="<?= esc($photoUrl) ?>" alt="<?= esc($trip['destination']) ?>"
                                         width="640" height="400" loading="lazy"
                                         class="w-full h-full object-cover">
                                <?php endif; ?>
                                <div class="absolute inset-0 bg-gradient-to-t from-[#1a0f09]/92 via-[#1a0f09]/35 to-transparent"></div>

                                <div class="absolute top-3 left-3">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold uppercase
                                        <?= $isDone ? 'bg-success-50 text-success-500' : 'bg-warning-50 text-warning-500' ?>">
                                        <?= esc(ucfirst($trip['status'])) ?>
                                    </span>
                                </div>

                                <div class="absolute bottom-3 inset-x-3 text-white">
                                    <h3 class="font-display font-extrabold text-xl leading-tight truncate">
                                        <?= esc($trip['destination']) ?>
                                    </h3>
                                    <p class="text-xs text-orange-50 mt-0.5 tabular-nums">
                                        <?= esc($trip['start_date']) ?> s/d <?= esc($trip['end_date']) ?>
                                    </p>
                                </div>
                            </div>

                            <div class="p-5 space-y-2 text-xs text-ink-soft">
                                <div class="flex justify-between items-center py-1 border-b border-line">
                                    <span>Peserta</span>
                                    <span class="font-bold text-ink tabular-nums"><?= esc($trip['people_count']) ?> Orang</span>
                                </div>
                                <div class="flex justify-between items-center py-1">
                                    <span>Anggaran</span>
                                    <span class="font-bold text-brand-700 tabular-nums"><?= esc($trip['currency']) ?> <?= number_format((float)$trip['budget'], 0, ',', '.') ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="p-5 pt-0">
                            <div class="pt-3 border-t border-line">
                                <?php if ($isDone): ?>
                                    <a href="<?= site_url('/trips/' . $trip['id']) ?>"
                                       class="min-h-[44px] flex items-center justify-center py-2.5 bg-brand-50 hover:bg-brand-600 hover:text-white text-brand-700 font-bold text-xs rounded-full transition">
                                        Buka Detail Rencana
                                    </a>
                                <?php else: ?>
                                    <a href="<?= site_url('/trips/' . $trip['id'] . '/loading') ?>"
                                       class="min-h-[44px] flex items-center justify-center py-2.5 bg-warning-50 hover:bg-warning-500 hover:text-white text-warning-500 font-bold text-xs rounded-full transition">
                                        Lihat Status Proses
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?= $this->endSection() ?>
