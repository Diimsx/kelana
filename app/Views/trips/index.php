<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $tripModel = new \App\Models\TripModel();
    $trashCount = $tripModel->onlyDeleted()->where('user_id', auth()->id())->countAllResults();
    $activeCount = $tripModel->where('user_id', auth()->id())->countAllResults();
?>

<div class="space-y-6" x-data="{
    confirmDeleteId: null
}">

    <!-- Top Navigation Tabs (Trip Saya vs Sampah) per Section 8.7 -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b border-line pb-4">
        <div class="flex items-center gap-3">
            <a href="<?= site_url('/trips') ?>"
               class="px-5 py-2.5 rounded-full text-xs font-bold transition flex items-center gap-2 bg-ink text-white shadow-lift">
                <i class="fa-solid fa-map-location-dot text-brand-400"></i>
                <span>Trip Saya</span>
                <span class="px-2 py-0.5 rounded-full bg-white/20 text-[10px]"><?= $activeCount ?></span>
            </a>

            <a href="<?= site_url('/trips/trash') ?>"
               class="px-5 py-2.5 rounded-full text-xs font-bold transition flex items-center gap-2 bg-surface text-ink-soft border border-line hover:border-brand-300">
                <i class="fa-regular fa-trash-can"></i>
                <span>Sampah</span>
                <?php if ($trashCount > 0): ?>
                    <span class="px-2 py-0.5 rounded-full bg-danger-50 text-danger-500 text-[10px]"><?= $trashCount ?></span>
                <?php endif; ?>
            </a>
        </div>

        <a href="<?= site_url('/trips/new') ?>" 
           class="px-6 py-2.5 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-lift transition flex items-center gap-2">
            <i class="fa-solid fa-plus text-xs"></i>
            <span>Buat Itinerary Baru</span>
        </a>
    </div>

    <!-- Pending Collaboration Invitations (Phase 3) -->
    <?php if (! empty($pendingInvites)): ?>
        <div class="bg-gradient-to-r from-amber-50 to-orange-50 rounded-2xl p-5 border border-amber-200 shadow-soft space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-xs font-bold text-amber-900 uppercase tracking-wider flex items-center gap-2">
                    <i class="fa-solid fa-envelope-open-text text-amber-600"></i>
                    <span>Undangan Kolaborasi Trip (<?= count($pendingInvites) ?>)</span>
                </h3>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <?php foreach ($pendingInvites as $inv): ?>
                    <div class="bg-surface rounded-xl p-4 border border-amber-200/60 shadow-2xs flex flex-col justify-between gap-3">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-sm text-ink font-display"><?= esc($inv['destination']) ?></span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $inv['role'] === 'editor' ? 'bg-emerald-100 text-emerald-700' : 'bg-blue-100 text-blue-700' ?>">
                                    <?= $inv['role'] === 'editor' ? '✏️ Editor' : '👀 Viewer' ?>
                                </span>
                            </div>
                            <p class="text-xs text-ink-soft mt-1">
                                Diundang oleh <strong class="text-ink">@<?= esc($inv['inviter_username'] ?? 'Teman') ?></strong>
                            </p>
                            <p class="text-[11px] text-ink-faint mt-0.5">
                                <i class="fa-regular fa-calendar mr-1"></i>
                                <?= esc($inv['start_date']) ?> s/d <?= esc($inv['end_date']) ?>
                            </p>
                        </div>
                        <div class="flex items-center gap-2 pt-2 border-t border-line">
                            <form action="<?= site_url('/collaborators/' . $inv['id'] . '/accept') ?>" method="post" class="flex-1">
                                <?= csrf_field() ?>
                                <button type="submit" class="w-full py-2 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-2xs transition">
                                    <i class="fa-solid fa-check mr-1"></i> Terima
                                </button>
                            </form>
                            <form action="<?= site_url('/collaborators/' . $inv['id'] . '/reject') ?>" method="post" class="flex-1">
                                <?= csrf_field() ?>
                                <button type="submit" class="w-full py-2 bg-canvas hover:bg-line text-ink-soft font-bold text-xs rounded-full border border-line transition">
                                    <i class="fa-solid fa-xmark mr-1"></i> Tolak
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Search & Status Filter Chips Bar (Section 8.7) -->
    <form action="<?= site_url('/trips') ?>" method="get" class="bg-surface p-4 rounded-2xl border border-line shadow-soft flex flex-col md:flex-row items-center justify-between gap-3">
        <!-- Search Input -->
        <div class="relative w-full md:w-80">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-brand-500">
                <i class="fa-solid fa-magnifying-glass text-xs"></i>
            </span>
            <input type="text" name="q" value="<?= esc($search ?? '') ?>" placeholder="Cari destinasi wisata..."
                   class="w-full pl-10 pr-4 py-2 bg-canvas border border-line rounded-field text-xs text-ink focus:outline-none focus:ring-2 focus:ring-brand-500">
        </div>

        <!-- Status Filter Chips (Semua, Selesai, Diproses, Gagal) -->
        <div class="flex items-center gap-1.5 overflow-x-auto w-full md:w-auto pb-1 md:pb-0 scrollbar-thin">
            <?php
                $currStatus = $status ?? '';
                $chips = [
                    '' => 'Semua Status',
                    'done' => 'Selesai',
                    'generating' => 'Diproses',
                    'failed' => 'Gagal'
                ];
                foreach ($chips as $val => $lbl):
            ?>
                <button type="submit" name="status" value="<?= $val ?>"
                        class="px-3.5 py-1.5 rounded-full text-xs font-bold transition whitespace-nowrap
                               <?= $currStatus === $val ? 'bg-brand-500 text-white shadow-sm' : 'bg-canvas text-ink-soft border border-line hover:border-brand-300' ?>">
                    <?= $lbl ?>
                </button>
            <?php endforeach; ?>

            <?php if (! empty($search) || ! empty($status)): ?>
                <a href="<?= site_url('/trips') ?>" class="px-3 py-1.5 rounded-full bg-canvas text-ink-faint hover:text-ink text-xs font-bold border border-line">
                    Reset
                </a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Trips Grid with Destination Photos (Section 8.7) -->
    <?php if (empty($trips)): ?>
        <div class="bg-surface rounded-card p-12 text-center border border-dashed border-line space-y-3">
            <div class="w-14 h-14 rounded-full bg-brand-50 text-brand-500 flex items-center justify-center text-2xl mx-auto shadow-sm">
                <i class="fa-regular fa-compass"></i>
            </div>
            <h3 class="font-display font-bold text-lg text-ink">Belum Ada Rencana Liburan</h3>
            <p class="text-xs text-ink-soft max-w-sm mx-auto">Mulai susun petualangan impian Anda dengan AI atau ubah filter pencarian di atas.</p>
            <div class="pt-2">
                <a href="<?= site_url('/trips/new') ?>" class="px-6 py-2.5 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-lift inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-plus text-xs"></i> Mulai Sekarang
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($trips as $t): ?>
                <?php
                    $photoUrl = \Config\Destinations::getPhoto($t['destination']);
                    $isDone = ($t['status'] === 'done');
                    $isPending = in_array($t['status'], ['pending', 'generating']);
                    $isFailed = ($t['status'] === 'failed');
                ?>
                <div class="bg-surface rounded-card border border-line overflow-hidden shadow-soft hover:shadow-lift hover:-translate-y-1 transition duration-300 flex flex-col justify-between"
                     :class="confirmDeleteId === <?= $t['id'] ?> ? 'ring-2 ring-danger-500' : ''">
                    
                    <div>
                        <!-- Destination Photo Header Preview -->
                        <div class="relative aspect-[16/10] overflow-hidden bg-gradient-to-tr from-brand-900 to-ink">
                            <?php if (! empty($photoUrl)): ?>
                                <img src="<?= esc($photoUrl) ?>" alt="<?= esc($t['destination']) ?>" 
                                     class="w-full h-full object-cover group-hover:scale-105 transition duration-500 <?= $isFailed ? 'grayscale' : '' ?>">
                            <?php endif; ?>
                            <div class="absolute inset-0 bg-gradient-to-t from-brand-900/90 via-brand-900/30 to-transparent"></div>

                            <!-- Status Badge -->
                            <div class="absolute top-3 left-3">
                                <?php if ($isDone): ?>
                                    <span class="px-2.5 py-1 rounded-full bg-success-50 text-success-500 text-[10px] font-extrabold uppercase shadow-sm">
                                        Selesai
                                    </span>
                                <?php elseif ($isPending): ?>
                                    <span class="px-2.5 py-1 rounded-full bg-warning-50 text-warning-500 text-[10px] font-extrabold uppercase shadow-sm animate-pulse">
                                        Diproses
                                    </span>
                                <?php else: ?>
                                    <span class="px-2.5 py-1 rounded-full bg-danger-50 text-danger-500 text-[10px] font-extrabold uppercase shadow-sm">
                                        Gagal
                                    </span>
                                <?php endif; ?>
                            </div>

                            <!-- Destination Title on Photo -->
                            <div class="absolute bottom-3 inset-x-3 text-white">
                                <h3 class="font-display font-extrabold text-xl leading-tight truncate">
                                    <?= esc($t['destination']) ?>
                                </h3>
                                <p class="text-[11px] text-white/80 mt-0.5">
                                    <?= esc($t['start_date']) ?> s/d <?= esc($t['end_date']) ?>
                                </p>
                            </div>
                        </div>

                        <!-- Card Body Meta -->
                        <div class="p-5 space-y-2.5 text-xs text-ink-soft">
                            <div class="flex justify-between items-center py-1 border-b border-line/60">
                                <span class="flex items-center gap-1.5">
                                    <i class="fa-solid fa-users text-ink-faint"></i> Peserta
                                </span>
                                <span class="font-bold text-ink"><?= esc($t['people_count']) ?> Orang</span>
                            </div>

                            <div class="flex justify-between items-center py-1 border-b border-line/60">
                                <span class="flex items-center gap-1.5">
                                    <i class="fa-solid fa-wallet text-ink-faint"></i> Anggaran
                                </span>
                                <span class="font-bold text-brand-600"><?= esc($t['currency']) ?> <?= number_format((float)$t['budget'], 0, ',', '.') ?></span>
                            </div>

                            <div class="flex justify-between items-center py-1">
                                <span class="text-[10px] text-ink-faint">Dibuat <?= date('d M Y', strtotime($t['created_at'])) ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- In-Card Action Toolbar & In-Card Delete Confirmation (Section 8.7) -->
                    <div class="p-5 pt-0">
                        <!-- Normal Actions -->
                        <div x-show="confirmDeleteId !== <?= $t['id'] ?>" class="flex items-center justify-between gap-2 pt-3 border-t border-line">
                            <?php if ($isDone): ?>
                                <a href="<?= site_url('/trips/' . $t['id']) ?>" 
                                   class="flex-1 py-2 text-center bg-brand-50 hover:bg-brand-500 hover:text-white text-brand-700 font-bold text-xs rounded-full transition">
                                    Buka Detail &rarr;
                                </a>
                            <?php else: ?>
                                <a href="<?= site_url('/trips/' . $t['id'] . '/loading') ?>" 
                                   class="flex-1 py-2 text-center bg-warning-50 hover:bg-warning-500 hover:text-white text-warning-500 font-bold text-xs rounded-full transition">
                                    Cek Status &rarr;
                                </a>
                            <?php endif; ?>

                            <button type="button" @click="confirmDeleteId = <?= $t['id'] ?>"
                                    class="p-2 text-ink-faint hover:text-danger-500 rounded-full transition" title="Pindahkan ke Tempat Sampah">
                                <i class="fa-regular fa-trash-can text-sm"></i>
                            </button>
                        </div>

                        <!-- In-Card Inline Confirmation per Section 8.7 -->
                        <div x-show="confirmDeleteId === <?= $t['id'] ?>" x-cloak 
                             class="p-3 rounded-2xl bg-danger-50 border border-danger-500/20 text-xs space-y-2">
                            <p class="font-bold text-danger-500 text-center">Pindahkan ke Sampah?</p>
                            <div class="flex gap-2">
                                <button type="button" @click="confirmDeleteId = null" 
                                        class="flex-1 py-1.5 bg-surface border border-line text-ink-soft rounded-lg font-bold text-[11px]">
                                    Batal
                                </button>
                                <form action="<?= site_url('/trips/' . $t['id'] . '/delete') ?>" method="post" class="flex-1">
                                    <?= csrf_field() ?>
                                    <button type="submit" 
                                            class="w-full py-1.5 bg-danger-500 hover:bg-danger-600 text-white rounded-lg font-bold text-[11px] shadow-sm">
                                        Ya, Buang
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

    <!-- Collaborated Trips Section (Phase 3) -->
    <?php if (! empty($collabTrips)): ?>
        <div class="space-y-4 pt-6 border-t border-line">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-display font-extrabold text-xl text-ink flex items-center gap-2">
                        <i class="fa-solid fa-users text-brand-500"></i>
                        <span>Trip Kolaborasi Bersama</span>
                    </h2>
                    <p class="text-xs text-ink-soft mt-0.5">Trip yang Anda rencanakan bersama teman atau traveler lain.</p>
                </div>
                <span class="px-3 py-1 bg-surface border border-line rounded-full text-xs font-bold text-ink-soft shadow-2xs">
                    <?= count($collabTrips) ?> Trip
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($collabTrips as $ct): ?>
                    <?php
                        $cPhoto = \Config\Destinations::getPhoto($ct['destination']);
                        $cBudget = (float)($ct['budget'] ?? 0);
                    ?>
                    <div class="group bg-surface rounded-card overflow-hidden border border-line hover:border-brand-300 shadow-soft hover:shadow-lift transition duration-300 flex flex-col justify-between">
                        <div>
                            <div class="relative h-40 overflow-hidden bg-ink">
                                <?php if (!empty($cPhoto)): ?>
                                    <img src="<?= esc($cPhoto) ?>" alt="<?= esc($ct['destination']) ?>"
                                         class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                                <?php endif; ?>
                                <div class="absolute inset-0 bg-gradient-to-t from-ink/90 via-ink/30 to-transparent"></div>

                                <div class="absolute top-3 left-3 flex items-center gap-1.5">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold <?= $ct['role'] === 'editor' ? 'bg-emerald-500 text-white' : 'bg-blue-500 text-white' ?> shadow-sm">
                                        <?= $ct['role'] === 'editor' ? '✏️ Editor' : '👀 Viewer' ?>
                                    </span>
                                </div>

                                <div class="absolute bottom-3 left-3 right-3 text-white">
                                    <h3 class="font-display font-extrabold text-lg tracking-tight leading-snug drop-shadow-sm">
                                        <?= esc($ct['destination']) ?>
                                    </h3>
                                    <p class="text-[11px] text-white/80">
                                        Owner: @<?= esc($ct['owner_username'] ?? 'Traveler') ?>
                                    </p>
                                </div>
                            </div>

                            <div class="p-5 space-y-3">
                                <div class="flex items-center justify-between text-xs text-ink-soft">
                                    <span class="flex items-center gap-1.5">
                                        <i class="fa-regular fa-calendar text-brand-500"></i>
                                        <?= esc($ct['start_date']) ?> s/d <?= esc($ct['end_date']) ?>
                                    </span>
                                    <span class="flex items-center gap-1.5">
                                        <i class="fa-solid fa-user-group text-brand-500"></i>
                                        <?= esc($ct['people_count']) ?> Org
                                    </span>
                                </div>
                                <div class="text-xs font-bold text-brand-600">
                                    Budget: <?= esc($ct['currency'] ?? 'IDR') ?> <?= number_format($cBudget, 0, ',', '.') ?>
                                </div>
                            </div>
                        </div>

                        <div class="p-5 pt-0">
                            <a href="<?= site_url('/trips/' . $ct['id']) ?>"
                               class="block w-full py-2.5 text-center bg-brand-50 hover:bg-brand-500 hover:text-white text-brand-700 font-bold text-xs rounded-full transition shadow-2xs">
                                Buka Itinerary Bersama &rarr;
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

</div>
<?= $this->endSection() ?>
