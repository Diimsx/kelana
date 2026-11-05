<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $tripModel = new \App\Models\TripModel();
    $trashCount = count($trips ?? []);
    $activeCount = $tripModel->where('user_id', auth()->id())->countAllResults();
?>

<div class="space-y-6" x-data="{
    confirmPurgeId: null
}">

    <!-- Top Navigation Tabs (Trip Saya vs Sampah) per Section 8.7 -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b border-line pb-4">
        <div class="flex items-center gap-3">
            <a href="<?= site_url('/trips') ?>"
               class="px-5 py-2.5 rounded-full text-xs font-bold transition flex items-center gap-2 bg-surface text-ink-soft border border-line hover:border-brand-300">
                <i class="fa-solid fa-map-location-dot"></i>
                <span>Trip Saya</span>
                <span class="px-2 py-0.5 rounded-full bg-canvas text-[10px]"><?= $activeCount ?></span>
            </a>

            <a href="<?= site_url('/trips/trash') ?>"
               class="px-5 py-2.5 rounded-full text-xs font-bold transition flex items-center gap-2 bg-ink text-white shadow-lift">
                <i class="fa-regular fa-trash-can text-danger-500"></i>
                <span>Sampah</span>
                <span class="px-2 py-0.5 rounded-full bg-danger-50 text-danger-500 text-[10px]"><?= $trashCount ?></span>
            </a>
        </div>

        <a href="<?= site_url('/trips') ?>" 
           class="px-5 py-2.5 bg-surface hover:bg-canvas text-ink-soft font-bold text-xs rounded-full border border-line transition">
            &larr; Kembali ke Riwayat
        </a>
    </div>

    <!-- Trash Notice -->
    <div class="p-4 rounded-2xl bg-danger-50 border border-danger-500/20 text-danger-500 text-xs flex items-center justify-between">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-triangle-exclamation text-base"></i>
            <span>Rencana yang dihapus ke tempat sampah dapat dipulihkan kembali atau dihapus permanen.</span>
        </div>
    </div>

    <?php if (empty($trips)): ?>
        <div class="bg-surface rounded-card p-12 text-center border border-dashed border-line space-y-3">
            <div class="w-14 h-14 rounded-full bg-canvas text-ink-faint flex items-center justify-center text-2xl mx-auto shadow-sm">
                <i class="fa-regular fa-trash-can"></i>
            </div>
            <h3 class="font-display font-bold text-lg text-ink">Tempat Sampah Bersih</h3>
            <p class="text-xs text-ink-soft max-w-sm mx-auto">Tidak ada rencana liburan yang sedang berada di tempat sampah.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($trips as $t): ?>
                <?php
                    $photoUrl = \Config\Destinations::getPhoto($t['destination']);
                ?>
                <div class="bg-surface rounded-card border border-line overflow-hidden shadow-soft flex flex-col justify-between"
                     :class="confirmPurgeId === <?= $t['id'] ?> ? 'ring-2 ring-danger-500' : ''">
                    
                    <div>
                        <!-- Destination Photo with Grayscale Filter (Section 8.4 & 8.7) -->
                        <div class="relative aspect-[16/10] overflow-hidden bg-slate-900">
                            <?php if (! empty($photoUrl)): ?>
                                <img src="<?= esc($photoUrl) ?>" alt="<?= esc($t['destination']) ?>" 
                                     class="w-full h-full object-cover grayscale opacity-60">
                            <?php endif; ?>
                            <div class="absolute inset-0 bg-gradient-to-t from-ink/90 via-ink/40 to-transparent"></div>

                            <div class="absolute top-3 left-3">
                                <span class="px-2.5 py-1 rounded-full bg-danger-50 text-danger-500 text-[10px] font-extrabold uppercase shadow-sm">
                                    Di Sampah
                                </span>
                            </div>

                            <div class="absolute bottom-3 inset-x-3 text-white">
                                <h3 class="font-display font-extrabold text-xl leading-tight truncate">
                                    <?= esc($t['destination']) ?>
                                </h3>
                                <p class="text-[11px] text-white/70 mt-0.5">
                                    Dihapus pada: <?= date('d M Y H:i', strtotime($t['deleted_at'])) ?>
                                </p>
                            </div>
                        </div>

                        <!-- Meta -->
                        <div class="p-5 space-y-2 text-xs text-ink-soft">
                            <div class="flex justify-between items-center py-1 border-b border-line/60">
                                <span>Periode:</span>
                                <span class="font-bold text-ink"><?= esc($t['start_date']) ?> s/d <?= esc($t['end_date']) ?></span>
                            </div>
                            <div class="flex justify-between items-center py-1">
                                <span>Anggaran Asli:</span>
                                <span class="font-bold text-ink"><?= esc($t['currency']) ?> <?= number_format((float)$t['budget'], 0, ',', '.') ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- In-Card Actions -->
                    <div class="p-5 pt-0">
                        <div x-show="confirmPurgeId !== <?= $t['id'] ?>" class="flex items-center gap-2 pt-3 border-t border-line">
                            <!-- Restore Form -->
                            <form action="<?= site_url('/trips/' . $t['id'] . '/restore') ?>" method="post" class="flex-1">
                                <?= csrf_field() ?>
                                <button type="submit" 
                                        class="w-full py-2 bg-brand-50 hover:bg-brand-500 hover:text-white text-brand-700 font-bold text-xs rounded-full transition flex items-center justify-center gap-1.5">
                                    <i class="fa-solid fa-rotate-left text-[11px]"></i>
                                    <span>Pulihkan</span>
                                </button>
                            </form>

                            <!-- Trigger Purge Confirm -->
                            <button type="button" @click="confirmPurgeId = <?= $t['id'] ?>"
                                    class="p-2 text-ink-faint hover:text-danger-500 rounded-full transition" title="Musnahkan Permanen">
                                <i class="fa-solid fa-fire text-sm"></i>
                            </button>
                        </div>

                        <!-- In-Card Purge Confirmation per Section 8.7 -->
                        <div x-show="confirmPurgeId === <?= $t['id'] ?>" x-cloak 
                             class="p-3 rounded-2xl bg-danger-50 border border-danger-500/20 text-xs space-y-2">
                            <p class="font-bold text-danger-500 text-center">Hapus Permanen? Tak Dapat Dibatalkan!</p>
                            <div class="flex gap-2">
                                <button type="button" @click="confirmPurgeId = null" 
                                        class="flex-1 py-1.5 bg-surface border border-line text-ink-soft rounded-lg font-bold text-[11px]">
                                    Batal
                                </button>
                                <form action="<?= site_url('/trips/' . $t['id'] . '/purge') ?>" method="post" class="flex-1">
                                    <?= csrf_field() ?>
                                    <button type="submit" 
                                            class="w-full py-1.5 bg-danger-500 hover:bg-danger-600 text-white rounded-lg font-bold text-[11px] shadow-sm">
                                        Musnahkan
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                </div>
            <?php endforeach; ?>
        </div>

        <div class="pt-4">
            <?= $pager->links() ?>
        </div>
    <?php endif; ?>

</div>
<?= $this->endSection() ?>
