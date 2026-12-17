<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $photoUrl = \Config\Destinations::getPhoto($trip['destination']);
    $photoMeta = \Config\Destinations::getMeta($trip['destination']);
    $budget = (float) ($trip['budget'] ?? 0);

    // Parse spending breakdown & total
    $spendingBreakdown = [];
    $spendingTotal = 0.0;
    if (isset($spending) && is_array($spending)) {
        if (isset($spending['breakdown']) && is_array($spending['breakdown'])) {
            $spendingBreakdown = $spending['breakdown'];
            $spendingTotal = (float)($spending['total'] ?? array_sum($spendingBreakdown));
        } else {
            foreach ($spending as $sItem) {
                if (is_array($sItem) && isset($sItem['category'])) {
                    $cat = $sItem['category'];
                    $amt = (float)($sItem['total_amount'] ?? $sItem['amount'] ?? 0);
                    $spendingBreakdown[$cat] = ($spendingBreakdown[$cat] ?? 0) + $amt;
                    $spendingTotal += $amt;
                }
            }
        }
    }

    // Fallback if spending table has no rows but itinerary has costs
    if ($spendingTotal == 0 && !empty($itinerary)) {
        foreach ($itinerary as $act) {
            $cat = !empty($act['category']) ? $act['category'] : 'Lainnya';
            $cost = (float)($act['estimated_cost'] ?? 0);
            $spendingBreakdown[$cat] = ($spendingBreakdown[$cat] ?? 0) + $cost;
            $spendingTotal += $cost;
        }
    }

    $budgetPercent = $budget > 0 ? min(100, round(($spendingTotal / $budget) * 100)) : 100;
    $remainingBudget = $budget - $spendingTotal;
    $isOverBudget = $budget > 0 && $remainingBudget < 0;
    $overBudgetAmount = $isOverBudget ? abs($remainingBudget) : 0;
    $lodgingSpent = (float) (($spendingBreakdown['lodging'] ?? 0) + ($spendingBreakdown['penginapan'] ?? 0));
    $canEdit = in_array($userRole ?? 'owner', ['owner', 'editor'], true);
    $nightsCount = (int) ($lodgingNights ?? 1);
    $safeLodgingBudget = (int) ($availableLodgingBudget ?? max(0, $budget - ($spendingTotal - $lodgingSpent)));

    // Prepare packing items & IDs for Smart Packing
    $packingGroups = [];
    $allPackingIds = [];
    if (!empty($packing)) {
        foreach ($packing as $p) {
            $cat = !empty($p['category']) ? $p['category'] : 'Umum';
            $packingGroups[$cat][] = $p;
            $allPackingIds[] = (string)($p['id'] ?? $p['item_name'] ?? '');
        }
    } elseif (!empty($packingByCategory)) {
        $pIdx = 1;
        foreach ($packingByCategory as $cat => $items) {
            foreach ($items as $name) {
                $pObj = is_array($name) ? $name : ['id' => $pIdx++, 'category' => $cat, 'item_name' => $name];
                $packingGroups[$cat][] = $pObj;
                $allPackingIds[] = (string)$pObj['id'];
            }
        }
    }
?>

<div class="space-y-6" x-data="tripDetail()">

    <!-- Hero Destination Photo Header -->
    <div class="relative rounded-card overflow-hidden bg-gradient-to-tr from-brand-900 to-ink shadow-lift min-h-[300px] flex flex-col justify-end p-6 sm:p-10 text-white">
        
        <?php if (! empty($photoUrl)): ?>
            <img src="<?= base_url(esc($photoUrl)) ?>" alt="<?= esc($trip['destination']) ?>" 
                 class="absolute inset-0 w-full h-full object-cover -z-0 scale-105 transition duration-1000">
        <?php endif; ?>

        <!-- Gradient Overlays -->
        <div class="absolute inset-0 bg-gradient-to-t from-brand-900/95 via-brand-900/50 to-transparent -z-0"></div>
        <div class="absolute inset-0 bg-gradient-to-r from-brand-900/80 via-transparent to-brand-900/40 -z-0"></div>

        <!-- Header Content -->
        <div class="relative z-10 flex flex-col lg:flex-row justify-between items-start lg:items-end gap-6">
            <div class="space-y-3 max-w-2xl">
                <!-- Badges Row -->
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-1 rounded-full bg-success-50 text-success-500 font-extrabold text-[11px] shadow-sm flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-success-500"></span>
                        <span>Selesai</span>
                    </span>

                    <span class="px-3 py-1 rounded-full bg-white/20 backdrop-blur-md text-white font-bold text-[11px]">
                        Versi <?= esc($version['version_no']) ?>
                    </span>

                    <span class="px-3 py-1 rounded-full bg-white/20 backdrop-blur-md text-white font-medium text-[11px]">
                        <i class="fa-solid fa-microchip mr-1 text-brand-300"></i>
                        <?= esc($version['model']) ?> (<?= esc($version['source']) ?>)
                    </span>

                    <?php if (($userRole ?? 'owner') !== 'owner'): ?>
                        <span class="px-3 py-1 rounded-full <?= ($userRole ?? 'owner') === 'editor' ? 'bg-emerald-500/80' : 'bg-blue-500/80' ?> backdrop-blur-md text-white font-bold text-[11px] shadow-sm flex items-center gap-1.5">
                            <i class="fa-solid fa-user-group text-[10px]"></i>
                            <span><?= ($userRole ?? 'owner') === 'editor' ? 'Editor Kolaborasi' : 'Viewer Kolaborasi' ?></span>
                        </span>
                    <?php endif; ?>

                    <?php if (! empty($photoMeta['object'])): ?>
                        <span class="px-2.5 py-1 rounded-full bg-black/40 text-[10px] text-white/80">
                            <?= esc($photoMeta['object']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <h1 class="font-display font-extrabold text-3xl sm:text-5xl tracking-tight text-white leading-tight">
                    <?= esc($trip['destination']) ?>
                </h1>

                <!-- Meta row: Date, duration, people, budget -->
                <div class="flex flex-wrap items-center gap-3 text-xs text-white/90 font-medium">
                    <span class="flex items-center gap-1.5">
                        <i class="fa-regular fa-calendar text-brand-300"></i>
                        <?= esc($trip['start_date']) ?> s/d <?= esc($trip['end_date']) ?>
                    </span>
                    <span>&bull;</span>
                    <span class="flex items-center gap-1.5">
                        <i class="fa-regular fa-clock text-brand-300"></i>
                        <?= esc($trip['start_time']) ?> - <?= esc($trip['end_time']) ?>
                    </span>
                    <span>&bull;</span>
                    <span class="flex items-center gap-1.5">
                        <i class="fa-solid fa-user-group text-brand-300"></i>
                        <?= esc($trip['people_count']) ?> Orang
                    </span>
                    <span>&bull;</span>
                    <span class="font-bold text-amber-300">
                        <?= esc($trip['currency']) ?> <?= number_format($budget, 0, ',', '.') ?>
                        <?php if ((int)$trip['people_count'] > 1): ?>
                            <span class="text-[11px] font-normal text-white/80">(Rp <?= number_format(round($budget / $trip['people_count']), 0, ',', '.') ?> / orang)</span>
                        <?php endif; ?>
                    </span>
                </div>

                <p class="text-xs text-white/85 italic leading-relaxed pt-1">
                    &ldquo;<?= esc($version['summary'] ?? 'Rencana perjalanan liburan terkurasi.') ?>&rdquo;
                </p>
            </div>

            <!-- Action Toolbar -->
            <div class="relative z-10 flex flex-wrap items-center gap-2">
                
                <!-- Version Dropdown -->
                <div class="relative" x-data="{ vOpen: false }">
                    <button type="button" @click="vOpen = !vOpen" 
                            class="px-4 py-2.5 bg-white/20 hover:bg-white/30 backdrop-blur-md text-white font-bold text-xs rounded-full flex items-center gap-2 transition">
                        <i class="fa-solid fa-code-branch text-brand-300"></i>
                        <span>Versi <?= esc($version['version_no']) ?></span>
                        <i class="fa-solid fa-chevron-down text-[10px]"></i>
                    </button>
                    <div x-show="vOpen" @click.outside="vOpen = false" x-cloak
                         class="absolute right-0 mt-2 w-56 bg-surface rounded-2xl shadow-lift border border-line py-2 z-50 text-xs text-ink">
                        <p class="px-4 py-1.5 text-[10px] font-bold text-ink-faint uppercase tracking-wider">Riwayat Versi (Maks 10)</p>
                        <?php foreach ($allVersions as $v): ?>
                            <a href="<?= site_url('/trips/' . $trip['id'] . '?v=' . $v['version_no']) ?>"
                               class="block px-4 py-2 hover:bg-brand-50 transition <?= $v['version_no'] == $version['version_no'] ? 'font-bold text-brand-600 bg-brand-50/50' : 'text-ink-soft' ?>">
                                Versi <?= $v['version_no'] ?> &bull; <span class="capitalize"><?= esc($v['source']) ?></span>
                                <span class="block text-[10px] text-ink-faint font-normal"><?= date('d M H:i', strtotime($v['created_at'])) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if (($userRole ?? 'owner') !== 'viewer'): ?>
                    <!-- AI Revision Trigger -->
                    <button type="button" @click="revisionModal = true"
                            class="px-4 py-2.5 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-lift transition flex items-center gap-1.5">
                        <i class="fa-solid fa-wand-magic-sparkles text-xs"></i>
                        <span>Revisi AI</span>
                    </button>

                    <!-- Edit Manual -->
                    <a href="<?= site_url('/trips/' . $trip['id'] . '/edit') ?>" 
                       class="px-4 py-2.5 bg-white/20 hover:bg-white/30 backdrop-blur-md text-white font-bold text-xs rounded-full transition">
                        <i class="fa-solid fa-pen-to-square mr-1"></i> Edit
                    </a>
                <?php endif; ?>

                <!-- Export Dropdown -->
                <div class="relative" x-data="{ expOpen: false }">
                    <button type="button" @click="expOpen = !expOpen" 
                            class="px-4 py-2.5 bg-white/20 hover:bg-white/30 backdrop-blur-md text-white font-bold text-xs rounded-full flex items-center gap-1.5 transition">
                        <i class="fa-solid fa-download"></i>
                        <span>Export</span>
                        <i class="fa-solid fa-chevron-down text-[10px]"></i>
                    </button>
                    <div x-show="expOpen" @click.outside="expOpen = false" x-cloak
                         class="absolute right-0 mt-2 w-44 bg-surface rounded-2xl shadow-lift border border-line py-1.5 z-50 text-xs text-ink">
                        <a href="<?= site_url('/trips/' . $trip['id'] . '/export/pdf?v=' . $version['version_no']) ?>" class="block px-4 py-2 hover:bg-brand-50 text-ink-soft font-semibold">
                            <i class="fa-regular fa-file-pdf text-danger-500 mr-2"></i> Dokumen PDF
                        </a>
                        <a href="<?= site_url('/trips/' . $trip['id'] . '/export/xlsx?v=' . $version['version_no']) ?>" class="block px-4 py-2 hover:bg-brand-50 text-ink-soft font-semibold">
                            <i class="fa-regular fa-file-excel text-success-500 mr-2"></i> Lembar Excel
                        </a>
                    </div>
                </div>

                <!-- Kolaborator (Multi-User Planning - Wanderlog Style) -->
                <?php if (($userRole ?? 'owner') === 'owner'): ?>
                    <a href="<?= site_url('/trips/' . $trip['id'] . '/collaborators') ?>"
                       class="px-4 py-2.5 bg-white/20 hover:bg-white/30 backdrop-blur-md text-white font-bold text-xs rounded-full transition flex items-center gap-1.5"
                       title="Kelola kolaborator trip ini">
                        <i class="fa-solid fa-users text-xs text-brand-300"></i>
                        <span>Kolaborator</span>
                        <?php if (!empty($collaborators)): ?>
                            <span class="px-1.5 py-0.2 rounded-full bg-brand-500 text-[10px] font-bold"><?= count($collaborators) ?></span>
                        <?php endif; ?>
                    </a>
                <?php else: ?>
                    <form action="<?= site_url('/trips/' . $trip['id'] . '/collaborators/leave') ?>" method="post"
                          onsubmit="return confirm('Apakah Anda yakin ingin keluar dari kolaborasi trip ini?');" class="inline">
                        <?= csrf_field() ?>
                        <button type="submit" class="px-4 py-2.5 bg-white/20 hover:bg-danger-500/80 backdrop-blur-md text-white font-bold text-xs rounded-full transition flex items-center gap-1.5"
                                title="Keluar dari kolaborasi">
                            <i class="fa-solid fa-right-from-bracket text-xs text-danger-300"></i>
                            <span>Keluar Trip</span>
                        </button>
                    </form>
                <?php endif; ?>

                <!-- Bagikan & Status Publikasi (Wanderlog & Rhyme Style) -->
                <button type="button" @click="publicShareModal = true" 
                        class="px-4 py-2.5 bg-white/20 hover:bg-white/30 backdrop-blur-md text-white font-bold text-xs rounded-full transition flex items-center gap-1.5">
                    <i class="fa-solid fa-share-nodes text-xs"></i>
                    <span>Bagikan</span>
                    <?php if (!empty($trip['is_public'])): ?>
                        <span class="w-2 h-2 rounded-full bg-emerald-400 inline-block" title="Trip Publik"></span>
                    <?php endif; ?>
                </button>
            </div>
        </div>
    </div>

    <!-- Estimation Disclaimer Banner (FR-PLN-07) -->
    <div class="px-5 py-3 rounded-2xl bg-brand-50 border border-brand-200 text-brand-800 text-xs flex items-center justify-between gap-3 shadow-soft">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-circle-info text-brand-500 text-sm"></i>
            <span><strong>Catatan Estimasi:</strong> Seluruh biaya tiket, jam operasional, dan durasi adalah perkiraan AI dan dapat bervariasi di lokasi.</span>
        </div>
        <span class="text-[10px] text-brand-600 font-bold uppercase tracking-wider hidden sm:inline">Kurasi AI Kelana</span>
    </div>

    <?php if ($isOverBudget): ?>
        <!-- Urgent Over-Budget Worst-Case Alert & Quick Mitigation Bar -->
        <div class="p-5 rounded-card bg-danger-50 border border-danger-500/30 shadow-soft space-y-3">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-danger-500 text-white flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <div>
                        <h3 class="font-display font-extrabold text-base text-ink">
                            Worst Case Aktif: Estimasi Pengeluaran Melebihi Budget!
                        </h3>
                        <p class="text-xs text-ink-soft mt-0.5 tabular-nums">
                            Total estimasi <strong class="text-ink">Rp <?= number_format($spendingTotal, 0, ',', '.') ?></strong> melampaui anggaran Anda <strong class="text-ink">Rp <?= number_format($budget, 0, ',', '.') ?></strong> (Kelebihan <strong class="text-danger-500">Rp <?= number_format($overBudgetAmount, 0, ',', '.') ?></strong>).
                        </p>
                    </div>
                </div>

                <?php if ($canEdit): ?>
                    <div class="flex flex-wrap items-center gap-2">
                        <form action="<?= site_url('/trips/' . $trip['id'] . '/budget/resolve') ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="mode" value="auto_balance">
                            <button type="submit"
                                    class="min-h-[40px] px-4 py-2 rounded-full bg-danger-500 hover:bg-red-700 text-white text-xs font-bold transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                                <i class="fa-solid fa-wand-magic-sparkles"></i>
                                <span>Atasi Kelebihan Budget Otomatis</span>
                            </button>
                        </form>
                        <button type="button" @click="tab = 'spending'"
                                class="min-h-[40px] px-4 py-2 rounded-full bg-white border border-line hover:border-brand-400 text-ink text-xs font-bold transition cursor-pointer">
                            Lihat Opsi Hemat Lainnya
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- 5 TABS NAVIGATION (Itinerary, Peta & Navigasi, Worst Case, Packing, Spending) -->
    <div class="bg-surface rounded-2xl border border-line p-1.5 shadow-soft">
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-1.5">
            <button type="button" @click="tab = 'itinerary'"
                    class="py-3 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 cursor-pointer"
                    :class="tab === 'itinerary' ? 'bg-brand-500 text-white shadow-sm' : 'text-ink-soft hover:bg-canvas'">
                <i class="fa-regular fa-calendar-days text-sm"></i>
                <span>Itinerary Per Hari</span>
            </button>

            <button type="button" @click="tab = 'map'"
                    class="py-3 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 cursor-pointer"
                    :class="tab === 'map' ? 'bg-brand-500 text-white shadow-sm' : 'text-ink-soft hover:bg-canvas'">
                <i class="fa-solid fa-map-location-dot text-sm"></i>
                <span>Peta & Navigasi</span>
            </button>

            <button type="button" @click="tab = 'worst_case'"
                    class="py-3 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 cursor-pointer"
                    :class="tab === 'worst_case' ? 'bg-brand-500 text-white shadow-sm' : 'text-ink-soft hover:bg-canvas'">
                <i class="fa-solid fa-shield-halved text-sm"></i>
                <span>Worst Case & Mitigasi</span>
            </button>

            <button type="button" @click="tab = 'packing'"
                    class="py-3 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 cursor-pointer"
                    :class="tab === 'packing' ? 'bg-brand-500 text-white shadow-sm' : 'text-ink-soft hover:bg-canvas'">
                <i class="fa-solid fa-suitcase-rolling text-sm"></i>
                <span>Smart Packing</span>
            </button>

            <button type="button" @click="tab = 'spending'"
                    class="py-3 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 cursor-pointer"
                    :class="tab === 'spending' ? 'bg-brand-500 text-white shadow-sm' : 'text-ink-soft hover:bg-canvas'">
                <i class="fa-solid fa-calculator text-sm"></i>
                <span>Spending Terhitung</span>
            </button>

            <button type="button" @click="tab = 'hotel'"
                    class="py-3 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 cursor-pointer"
                    :class="tab === 'hotel' ? 'bg-brand-500 text-white shadow-sm' : 'text-ink-soft hover:bg-canvas'">
                <i class="fa-solid fa-hotel text-sm"></i>
                <span>Hotel & Penginapan</span>
            </button>
        </div>
    </div>

    <!-- Tab 1: Itinerary -->
    <div x-show="tab === 'itinerary'" class="space-y-6">
        <?php
            // Group itinerary items by day
            $days = $itineraryByDay ?? [];
            if (empty($days) && !empty($itinerary)) {
                foreach ($itinerary as $item) {
                    $d = (int) ($item['day'] ?? $item['day_number'] ?? 1);
                    $days[$d][] = $item;
                }
                ksort($days);
            }
            $dayCount = count($days) > 0 ? count($days) : 1;
        ?>

        <!-- BMKG Official Weather Forecast Widget -->
        <?php if (!empty($weatherForecast['days'])): ?>
            <div class="bg-surface rounded-card border border-line p-5 shadow-soft space-y-3.5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-line pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-sm font-bold shadow-xs">
                            <i class="fa-solid fa-cloud-sun"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-display font-bold text-sm text-ink">Prakiraan Cuaca BMKG</span>
                                <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 font-extrabold text-[9px] uppercase tracking-wider">
                                    Resmi BMKG
                                </span>
                            </div>
                            <p class="text-[10px] text-ink-faint">
                                <?= esc($weatherForecast['location'] ?? $trip['destination']) ?> &bull; Data BMKG (Badan Meteorologi, Klimatologi, dan Geofisika)
                            </p>
                        </div>
                    </div>
                    <span class="text-[11px] text-ink-faint hidden sm:inline">
                        <?= ! empty($weatherForecast['is_long_range']) ? ('Referensi Terkini (H+' . (int) ($weatherForecast['lead_days'] ?? 4) . ')') : 'Prakiraan Harian Real-Time' ?>
                    </span>
                </div>

                <?php if (! empty($weatherForecast['accuracy_note'])): ?>
                    <div class="px-3.5 py-2.5 rounded-xl bg-amber-50 border border-amber-200/80 text-[11px] text-amber-900 flex items-center gap-2">
                        <i class="fa-solid fa-clock text-amber-600 shrink-0"></i>
                        <span><?= esc($weatherForecast['accuracy_note']) ?></span>
                    </div>
                <?php endif; ?>

                <!-- Weather Cards Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-<?= min(4, count($weatherForecast['days'])) ?> gap-3">
                    <?php foreach ($weatherForecast['days'] as $wf): ?>
                        <div class="p-3.5 rounded-2xl bg-canvas border border-line/80 flex items-center justify-between gap-3 shadow-2xs hover:border-brand-200 transition">
                            <div class="space-y-1">
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-brand-600 block">
                                    Hari Ke-<?= $wf['day'] ?> (<?= esc($wf['date']) ?>)
                                </span>
                                <h5 class="font-bold text-xs text-ink leading-tight"><?= esc($wf['condition']) ?></h5>
                                <div class="flex items-center gap-2 text-[11px] text-ink-soft">
                                    <span class="font-extrabold text-ink"><?= $wf['temp_avg'] ?>&deg;C</span>
                                    <span class="text-ink-faint">(<?= $wf['temp_min'] ?>&deg; - <?= $wf['temp_max'] ?>&deg;)</span>
                                </div>
                                <p class="text-[10px] text-ink-faint line-clamp-1" title="<?= esc($wf['advice']) ?>">
                                    <?= esc($wf['advice']) ?>
                                </p>
                            </div>
                            <div class="w-12 h-12 shrink-0 flex items-center justify-center">
                                <img src="<?= esc($wf['icon_url']) ?>" alt="<?= esc($wf['condition']) ?>" class="w-10 h-10 object-contain drop-shadow-xs" loading="lazy">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Day Selector Pills -->
        <div class="flex items-center gap-2 overflow-x-auto pb-2 scrollbar-thin">
            <?php foreach (array_keys($days) as $dayNum): ?>
                <button type="button" @click="activeDay = <?= $dayNum ?>"
                        class="px-5 py-2.5 rounded-full text-xs font-bold transition whitespace-nowrap shadow-soft"
                        :class="activeDay === <?= $dayNum ?> ? 'bg-ink text-white shadow-lift' : 'bg-surface text-ink-soft border border-line hover:border-brand-300'">
                    Hari Ke-<?= $dayNum ?>
                </button>
            <?php endforeach; ?>
        </div>

        <!-- Timeline Items for Active Day -->
        <?php if (empty($days)): ?>
            <div class="bg-surface rounded-card border border-line p-8 text-center text-ink-soft">
                <i class="fa-solid fa-calendar-xmark text-3xl mb-2 text-ink-faint"></i>
                <p class="text-xs">Belum ada item itinerary untuk versi ini.</p>
            </div>
        <?php else: ?>
            <?php foreach ($days as $dayNum => $items): ?>
                <?php
                    $dayLocations = [];
                    foreach ($items as $it) {
                        $loc = trim((string)($it['location'] ?? $it['location_name'] ?? ''));
                        if (!empty($loc)) {
                            $dayLocations[] = $loc;
                        }
                    }
                    $dailyRouteUrl = '';
                    if (!empty($dayLocations)) {
                        $origin = urlencode($dayLocations[0] . ', ' . $trip['destination']);
                        $destinationLoc = urlencode(end($dayLocations) . ', ' . $trip['destination']);
                        $waypoints = [];
                        if (count($dayLocations) > 2) {
                            for ($i = 1; $i < count($dayLocations) - 1; $i++) {
                                $waypoints[] = urlencode($dayLocations[$i] . ', ' . $trip['destination']);
                            }
                        }
                        $waypointsParam = !empty($waypoints) ? '&waypoints=' . implode('%7C', $waypoints) : '';
                        $dailyRouteUrl = "https://www.google.com/maps/dir/?api=1&origin={$origin}&destination={$destinationLoc}{$waypointsParam}&travelmode=driving";
                    }
                ?>
                <div x-show="activeDay === <?= $dayNum ?>" class="space-y-4">
                    <div class="bg-surface rounded-card border border-line p-6 shadow-soft space-y-6">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 border-b border-line pb-4">
                            <div>
                                <span class="text-xs font-bold uppercase tracking-wider text-brand-600">Agenda Harian</span>
                                <h3 class="font-display font-extrabold text-xl text-ink">Hari Ke-<?= $dayNum ?></h3>
                            </div>
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <span class="text-xs font-bold text-ink-soft mr-1"><?= count($items) ?> Aktivitas Terjadwal</span>
                                
                                <button type="button" @click="openAddActivity(<?= $dayNum ?>)" 
                                        class="px-3.5 py-1.5 bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold rounded-full transition shadow-2xs flex items-center gap-1.5 cursor-pointer"
                                        title="Tambah aktivitas kustom pada hari ini">
                                    <i class="fa-solid fa-plus text-[10px]"></i>
                                    <span>Tambah Aktivitas</span>
                                </button>

                                <?php if (!empty($dailyRouteUrl)): ?>
                                    <a href="<?= $dailyRouteUrl ?>" target="_blank" rel="noopener noreferrer" 
                                       class="px-3.5 py-1.5 bg-brand-50 hover:bg-brand-100 text-brand-700 text-xs font-bold rounded-full border border-brand-200 transition shadow-2xs flex items-center gap-1.5"
                                       title="Buka rute perjalanan hari ini di Google Maps">
                                        <i class="fa-solid fa-route text-brand-500"></i>
                                        <span>Rute Hari Ke-<?= $dayNum ?></span>
                                        <i class="fa-solid fa-arrow-up-right-from-square text-[9px] text-brand-400"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Timeline per hour (SortableJS drag-and-drop enabled) -->
                        <div id="timeline-day-<?= $dayNum ?>" data-day="<?= $dayNum ?>" class="sortable-timeline relative pl-6 space-y-6 before:absolute before:left-2 before:top-3 before:bottom-3 before:w-0.5 before:bg-line">
                            <?php foreach ($items as $act): ?>
                                <?php
                                    $time = $act['time'] ?? $act['activity_time'] ?? '09:00';
                                    $title = $act['title'] ?? $act['activity_title'] ?? 'Aktivitas';
                                    $location = $act['location'] ?? $act['location_name'] ?? '';
                                    $cost = (float)($act['estimated_cost'] ?? 0);
                                    $notes = $act['notes'] ?? '';
                                    $cat = strtolower(trim((string)($act['category'] ?? 'wisata')));
                                    $catClass = match($cat) {
                                        'food', 'makan', 'kuliner' => 'bg-brand-500 text-white',
                                        'sight', 'wisata', 'attraction' => 'bg-brand-100 text-brand-800 border border-brand-200',
                                        'transport', 'transportasi' => 'bg-ink text-white',
                                        default => 'bg-surface border border-line text-ink-soft'
                                    };
                                    $isBm = in_array($title, $bookmarkedPlaces ?? []);
                                ?>
                                <div data-id="<?= $act['id'] ?>" class="sortable-item relative pl-4 group">
                                    <!-- Timeline bullet -->
                                    <span class="absolute -left-6 top-1.5 w-4 h-4 rounded-full border-2 border-surface bg-brand-500 shadow-sm"></span>

                                    <div class="bg-canvas rounded-2xl p-4 border border-line hover:border-brand-200 hover:shadow-soft transition space-y-2">
                                        <div class="flex flex-wrap justify-between items-start gap-2">
                                            <div class="flex items-center gap-2">
                                                <!-- Drag Handle for Wanderlog Sortable -->
                                                <i class="fa-solid fa-grip-vertical handle text-ink-faint hover:text-brand-500 cursor-grab active:cursor-grabbing text-xs py-1 px-0.5" title="Tarik untuk mengatur urutan agenda"></i>

                                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase <?= $catClass ?>">
                                                    <?= esc($act['category'] ?? 'Wisata') ?>
                                                </span>
                                                <span class="text-xs font-extrabold text-ink"><?= substr(esc($time), 0, 5) ?></span>
                                                <?php if (!empty($act['is_manual'])): ?>
                                                    <span class="px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-amber-700 text-[10px] font-bold">Manual</span>
                                                <?php endif; ?>
                                            </div>

                                            <div class="flex items-center gap-2">
                                                <?php if ($cost > 0): ?>
                                                    <span class="text-xs font-bold text-brand-600 bg-brand-50 px-2.5 py-0.5 rounded-full">
                                                        Rp <?= number_format($cost, 0, ',', '.') ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-[10px] font-bold text-success-500 bg-success-50 px-2 py-0.5 rounded-full">
                                                        Gratis
                                                    </span>
                                                <?php endif; ?>

                                                <!-- Bookmark Button -->
                                                <form action="<?= site_url('/bookmarks/toggle') ?>" method="POST" class="inline">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="place_name" value="<?= esc($title) ?>">
                                                    <input type="hidden" name="place_location" value="<?= esc($location) ?>">
                                                    <input type="hidden" name="category" value="<?= esc($cat === 'food' || $cat === 'makan' || $cat === 'kuliner' ? 'Kuliner' : 'Wisata') ?>">
                                                    <button type="submit" class="w-7 h-7 rounded-lg border text-xs transition flex items-center justify-center cursor-pointer <?= $isBm ? 'bg-amber-500 text-white border-amber-500 shadow-2xs' : 'bg-surface border-line text-ink-faint hover:text-amber-500 hover:bg-amber-50' ?>" title="<?= $isBm ? 'Tersimpan di koleksimu' : 'Simpan tempat ini' ?>">
                                                        <i class="<?= $isBm ? 'fa-solid' : 'fa-regular' ?> fa-bookmark text-[11px]"></i>
                                                    </button>
                                                </form>

                                                <!-- Edit Item Button -->
                                                <button type="button" @click="openEditActivity(<?= esc(json_encode($act)) ?>)"
                                                        class="w-7 h-7 rounded-lg bg-surface border border-line text-ink-faint hover:text-brand-600 hover:bg-brand-50 text-xs transition flex items-center justify-center cursor-pointer" title="Edit aktivitas">
                                                    <i class="fa-regular fa-pen-to-square text-[11px]"></i>
                                                </button>

                                                <!-- Delete Item Button -->
                                                <form action="<?= site_url('/trips/' . $trip['id'] . '/itinerary/' . $act['id'] . '/delete') ?>" method="POST" class="inline" onsubmit="return confirm('Hapus agenda ini dari jadwal?');">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="w-7 h-7 rounded-lg bg-surface border border-line text-ink-faint hover:text-danger-500 hover:bg-danger-50 text-xs transition flex items-center justify-center cursor-pointer" title="Hapus aktivitas">
                                                        <i class="fa-regular fa-trash-can text-[11px]"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>

                                        <h4 class="font-bold text-sm text-ink"><?= esc($title) ?></h4>

                                        <!-- Google Maps Places Rating & Verification -->
                                        <?php if (! empty($act['google_place']) && ! empty($act['google_place']['rating'])): ?>
                                            <div class="flex items-center gap-2 flex-wrap text-xs pt-0.5">
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 text-amber-900 font-bold text-[11px] border border-amber-200/80 shadow-2xs">
                                                    <i class="fa-solid fa-star text-amber-500 text-[10px]"></i>
                                                    <span><?= number_format((float) $act['google_place']['rating'], 1) ?></span>
                                                    <?php if (! empty($act['google_place']['user_rating_count'])): ?>
                                                        <span class="text-ink-faint font-normal text-[10px]">(<?= number_format((int) $act['google_place']['user_rating_count']) ?> ulasan)</span>
                                                    <?php endif; ?>
                                                </span>

                                                <?php if ($act['google_place']['is_open'] !== null): ?>
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold <?= $act['google_place']['is_open'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' ?>">
                                                        <span class="w-1.5 h-1.5 rounded-full <?= $act['google_place']['is_open'] ? 'bg-emerald-500' : 'bg-rose-500' ?>"></span>
                                                        <?= $act['google_place']['is_open'] ? 'Buka Sekarang' : 'Tutup' ?>
                                                    </span>
                                                <?php endif; ?>

                                                <?php if (! empty($act['google_place']['category'])): ?>
                                                    <span class="text-[10px] text-ink-faint hidden sm:inline">
                                                        &bull; <?= esc($act['google_place']['category']) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if (! empty($location)): ?>
                                            <div class="flex items-center justify-between flex-wrap gap-2 pt-0.5">
                                                <p class="text-xs text-ink-soft flex items-center gap-1.5">
                                                    <i class="fa-solid fa-location-dot text-brand-500 text-[11px]"></i>
                                                    <span class="font-semibold text-ink"><?= esc($location) ?></span>
                                                </p>

                                                <div class="flex items-center gap-1.5">
                                                    <?php
                                                        $mapQuery = (stripos($location, $trip['destination']) !== false) 
                                                            ? $location 
                                                            : ($location . ', ' . $trip['destination']);
                                                        $finalMapsUrl = ! empty($act['google_place']['google_maps_url']) 
                                                            ? $act['google_place']['google_maps_url'] 
                                                            : ('https://www.google.com/maps/search/?api=1&query=' . urlencode($mapQuery));
                                                    ?>
                                                    <!-- Modal preview button -->
                                                    <button type="button" @click="openMapModal('<?= esc(addslashes($location)) ?>')" 
                                                            class="inline-flex items-center gap-1 text-[11px] font-semibold text-ink-soft hover:text-brand-600 bg-white hover:bg-brand-50/50 px-2.5 py-1 rounded-lg border border-line transition shadow-2xs cursor-pointer"
                                                            title="Pratinjau titik maps di sini">
                                                        <i class="fa-solid fa-location-dot text-[10px] text-brand-500"></i>
                                                        <span>Titik Maps</span>
                                                    </button>

                                                    <!-- Direct Google Maps search / navigation link -->
                                                    <a href="<?= esc($finalMapsUrl) ?>" 
                                                       target="_blank" rel="noopener noreferrer"
                                                       class="inline-flex items-center gap-1 text-[11px] font-bold text-brand-600 hover:text-brand-700 bg-brand-50 hover:bg-brand-100 px-2.5 py-1 rounded-lg border border-brand-200/60 transition shadow-2xs"
                                                       title="Buka titik spesifik di Google Maps">
                                                        <i class="fa-solid fa-diamond-turn-right text-[10px]"></i>
                                                        <span>Google Maps</span>
                                                        <i class="fa-solid fa-arrow-up-right-from-square text-[9px] text-brand-400"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (! empty($notes)): ?>
                                            <p class="text-xs text-ink-soft/90 italic bg-white/70 p-2.5 rounded-xl border border-line/60">
                                                &ldquo;<?= esc($notes) ?>&rdquo;
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Tab 2: Map & Navigation -->
    <div x-show="tab === 'map'" class="space-y-6">
        <div class="bg-surface rounded-card border border-line p-6 shadow-soft space-y-6">
            
            <!-- Map Header & Global Actions -->
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 border-b border-line pb-4">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-brand-600" aria-hidden="true"></span>
                        <span class="text-xs font-bold uppercase tracking-wider text-brand-700">Peta &amp; Navigasi Wisata</span>
                    </div>
                    <h3 class="font-display font-extrabold text-2xl text-ink mt-0.5">
                        Eksplorasi Wilayah <?= esc($trip['destination']) ?>
                    </h3>
                    <p class="text-xs text-ink-soft mt-1">
                        Peta interaktif terhubung langsung ke Google Maps untuk navigasi GPS dan rute perjalanan Anda.
                    </p>
                </div>

                <!-- Google Maps External Direction Actions -->
                <div class="flex items-center gap-2 flex-wrap">
                    <a href="https://www.google.com/maps/search/?api=1&query=<?= urlencode($trip['destination'] . ', Indonesia') ?>" 
                       target="_blank" rel="noopener noreferrer"
                       class="px-4 py-2 bg-brand-50 hover:bg-brand-100 text-brand-700 font-bold text-xs rounded-full border border-brand-200 transition shadow-2xs flex items-center gap-2">
                        <i class="fa-solid fa-map-location-dot text-brand-500"></i>
                        <span>Buka di Google Maps</span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-brand-400"></i>
                    </a>

                    <a href="https://www.google.com/maps/dir/?api=1&destination=<?= urlencode($trip['destination'] . ', Indonesia') ?>" 
                       target="_blank" rel="noopener noreferrer"
                       class="px-4 py-2 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-lift transition flex items-center gap-2">
                        <i class="fa-solid fa-location-arrow text-xs"></i>
                        <span>Petunjuk Arah</span>
                    </a>
                </div>
            </div>

            <!-- Active Target Focus Banner -->
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 p-3.5 bg-brand-50/70 border border-brand-200/80 rounded-2xl text-xs">
                <div class="flex items-center gap-2.5">
                    <span class="w-7 h-7 rounded-xl bg-brand-500 text-white flex items-center justify-center text-xs shadow-xs shrink-0">
                        <i class="fa-solid fa-location-dot"></i>
                    </span>
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-brand-600">Fokus Lokasi Peta Saat Ini:</span>
                        <p class="font-bold text-ink" x-text="activeMapLocation"></p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a :href="'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(getMapQuery(activeMapLocation))"
                       target="_blank" rel="noopener noreferrer"
                       class="px-3 py-1.5 bg-white text-brand-700 hover:bg-brand-100 rounded-xl font-bold border border-brand-200 transition text-[11px] flex items-center gap-1.5 shadow-2xs">
                        <span>Buka Titik Ini di Google Maps</span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-[9px] text-brand-400"></i>
                    </a>
                </div>
            </div>

            <!-- 2-Column: Embedded Interactive Google Map (Left 8 cols) + Points Explorer (Right 4 cols) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                
                <!-- Left: Embedded Google Maps Iframe (100% Free & Interactive) -->
                <div class="lg:col-span-8 rounded-2xl overflow-hidden border border-line shadow-soft bg-canvas relative">
                    <iframe :src="'https://maps.google.com/maps?q=' + encodeURIComponent(getMapQuery(activeMapLocation)) + '&t=&z=14&ie=UTF8&iwloc=&output=embed'"
                            class="w-full h-[420px] sm:h-[500px] border-0"
                            loading="lazy"
                            allowfullscreen>
                    </iframe>
                </div>

                <!-- Right: Itinerary Stops Explorer -->
                <div class="lg:col-span-4 space-y-4">
                    <div class="bg-canvas rounded-2xl p-4 border border-line space-y-3 max-h-[500px] overflow-y-auto scrollbar-thin">
                        <div class="flex items-center justify-between border-b border-line pb-2">
                            <span class="text-xs font-bold text-ink uppercase tracking-wider">Titik Kunjungan</span>
                            <span class="text-[10px] font-semibold text-ink-faint">Klik untuk sorot peta</span>
                        </div>

                        <!-- Reset to Destination Button -->
                        <button type="button" @click="selectMapLocation('<?= esc(addslashes($trip['destination'])) ?>')"
                                class="w-full p-2.5 rounded-xl border transition text-left text-xs flex items-center justify-between cursor-pointer"
                                :class="activeMapLocation === '<?= esc(addslashes($trip['destination'])) ?>' ? 'bg-brand-500 text-white font-bold border-brand-500 shadow-sm' : 'bg-white hover:bg-brand-50 text-ink-soft border-line'">
                            <span class="flex items-center gap-2">
                                <i class="fa-solid fa-earth-asia"></i>
                                <span>Pusat <?= esc($trip['destination']) ?></span>
                            </span>
                            <i class="fa-solid fa-eye text-xs"></i>
                        </button>

                        <!-- Grouped by Day -->
                        <?php foreach ($days as $dayNum => $items): ?>
                            <div class="space-y-1.5 pt-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-bold text-brand-700 bg-brand-50 px-2 py-0.5 rounded-md">
                                        Hari Ke-<?= $dayNum ?>
                                    </span>
                                    <?php
                                        $dLocs = [];
                                        foreach ($items as $it) {
                                            $l = trim((string)($it['location'] ?? $it['location_name'] ?? ''));
                                            if (!empty($l)) $dLocs[] = $l;
                                        }
                                    ?>
                                    <?php if (!empty($dLocs)): ?>
                                        <a href="https://www.google.com/maps/dir/?api=1&origin=<?= urlencode($dLocs[0] . ', ' . $trip['destination']) ?>&destination=<?= urlencode(end($dLocs) . ', ' . $trip['destination']) ?>&travelmode=driving" 
                                           target="_blank" rel="noopener noreferrer"
                                           class="text-[10px] font-bold text-brand-600 hover:underline">
                                            Rute H-<?= $dayNum ?> &rarr;
                                        </a>
                                    <?php endif; ?>
                                </div>

                                <?php foreach ($items as $act): ?>
                                    <?php
                                        $actLoc = trim((string)($act['location'] ?? $act['location_name'] ?? ''));
                                        $actTitle = $act['title'] ?? $act['activity_title'] ?? 'Aktivitas';
                                        $actTime = substr((string)($act['time'] ?? $act['activity_time'] ?? '09:00'), 0, 5);
                                    ?>
                                    <?php if (!empty($actLoc)): ?>
                                        <button type="button" @click="selectMapLocation('<?= esc(addslashes($actLoc)) ?>')"
                                                class="w-full p-2.5 rounded-xl border transition text-left text-xs flex items-center justify-between gap-2 cursor-pointer"
                                                :class="activeMapLocation === '<?= esc(addslashes($actLoc)) ?>' ? 'bg-brand-500 text-white font-bold border-brand-500 shadow-sm' : 'bg-white hover:bg-brand-50 text-ink-soft border-line'">
                                            <div class="truncate">
                                                <p class="truncate font-semibold"><?= esc($actLoc) ?></p>
                                                <p class="text-[10px] truncate" :class="activeMapLocation === '<?= esc(addslashes($actLoc)) ?>' ? 'text-white/80' : 'text-ink-faint'">
                                                    <?= $actTime ?> &bull; <?= esc($actTitle) ?>
                                                </p>
                                            </div>
                                            <i class="fa-solid fa-chevron-right text-[10px] shrink-0" :class="activeMapLocation === '<?= esc(addslashes($actLoc)) ?>' ? 'text-white' : 'text-ink-faint'"></i>
                                        </button>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>

        </div>
    </div>

    <!-- Tab 3: Worst Case Scenarios -->
    <div x-show="tab === 'worst_case'" class="space-y-4">
        <div class="bg-surface rounded-card border border-line p-6 shadow-soft space-y-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-brand-600">Mitigasi Risiko & Cadangan</span>
                <h3 class="font-display font-extrabold text-2xl text-ink mt-0.5">Worst Case Scenario</h3>
                <p class="text-xs text-ink-soft">Rencana darurat yang disiapkan AI agar liburan Anda tetap aman saat menghadapi cuaca buruk, kemacetan, maupun pembengkakan anggaran.</p>
            </div>

            <?php if ($isOverBudget && $canEdit): ?>
                <div class="p-5 rounded-2xl bg-danger-50 border border-danger-500/30 space-y-3">
                    <div class="flex items-start justify-between gap-3 flex-wrap">
                        <div>
                            <span class="px-3 py-1 rounded-full text-[10px] font-extrabold uppercase bg-danger-500 text-white inline-flex items-center gap-1">
                                <i class="fa-solid fa-wallet"></i>
                                <span>Mitigasi Kelebihan Budget (+Rp <?= number_format($overBudgetAmount, 0, ',', '.') ?>)</span>
                            </span>
                            <h4 class="font-bold text-sm text-ink mt-2">Pengeluaran Anda Saat Ini Di Luar Budget</h4>
                            <p class="text-xs text-ink-soft mt-0.5">Pilih langkah perbaikan instan di bawah untuk menormalkan kembali biaya perjalanan Anda:</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <form action="<?= site_url('/trips/' . $trip['id'] . '/budget/resolve') ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="mode" value="auto_balance">
                            <button type="submit" class="min-h-[40px] px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition shadow-sm cursor-pointer">
                                Pangkas Item Opsional & Sesuaikan Budget (Versi Baru)
                            </button>
                        </form>
                        <form action="<?= site_url('/trips/' . $trip['id'] . '/budget/resolve') ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="mode" value="downgrade_lodging">
                            <button type="submit" class="min-h-[40px] px-4 py-2 rounded-xl bg-white border border-line hover:border-brand-500 text-ink text-xs font-bold transition cursor-pointer">
                                Turunkan ke Penginapan Termurah
                            </button>
                        </form>
                        <form action="<?= site_url('/trips/' . $trip['id'] . '/budget/resolve') ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="mode" value="increase_budget">
                            <button type="submit" class="min-h-[40px] px-4 py-2 rounded-xl bg-white border border-line hover:border-brand-500 text-ink text-xs font-bold transition cursor-pointer tabular-nums">
                                Naikkan Budget Jadi Rp <?= number_format($spendingTotal, 0, ',', '.') ?>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                <?php foreach ($worstCases as $wc): ?>
                    <div class="p-5 rounded-2xl bg-canvas border border-line hover:border-brand-200 hover:shadow-soft transition space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="px-3 py-1 rounded-full text-[10px] font-extrabold uppercase bg-danger-50 text-danger-500 flex items-center gap-1">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                                <span>Potensi Risiko</span>
                            </span>
                        </div>

                        <h4 class="font-bold text-sm text-ink"><?= esc($wc['scenario']) ?></h4>

                        <div class="text-xs text-ink-soft space-y-1">
                            <p><strong>Dampak:</strong> <?= esc($wc['impact']) ?></p>
                        </div>

                        <!-- Backup Plan Box -->
                        <div class="p-3.5 rounded-xl bg-brand-50 border border-brand-200/80 text-xs text-brand-900 space-y-2">
                            <span class="font-extrabold text-[10px] uppercase tracking-wider text-brand-600 block">
                                <i class="fa-solid fa-lightbulb mr-1"></i> Rencana Cadangan (Backup Plan):
                            </span>
                            <p class="font-medium leading-relaxed"><?= esc($wc['backup_plan']) ?></p>

                            <!-- Apply Worst-Case Backup Plan Button -->
                            <form action="<?= site_url('/trips/' . $trip['id'] . '/worst-case/' . $wc['id'] . '/apply') ?>" method="post"
                                  onsubmit="return confirm('Terapkan rencana cadangan ini ke itinerary? Jadwal aktivitas luar ruangan akan otomatis digantikan rencana cadangan ini dan disimpan sebagai versi baru.');" class="pt-1">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="w-full py-2 px-3 bg-brand-500 hover:bg-brand-600 text-white rounded-xl text-xs font-bold transition shadow-soft flex items-center justify-center gap-1.5 cursor-pointer">
                                    <i class="fa-solid fa-wand-magic-sparkles text-xs"></i>
                                    <span>Terapkan Rencana Cadangan ke Itinerary</span>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Tab 4: Packing List -->
    <div x-show="tab === 'packing'" class="space-y-6">

        <!-- Progress Card -->
        <div class="bg-ink text-white rounded-card p-6 sm:p-8 shadow-lift border border-line/20 space-y-4">
            <div class="flex justify-between items-center flex-wrap gap-4">
                <div>
                    <span class="text-xs font-bold text-brand-400 uppercase tracking-wider">Smart Packing Progress</span>
                    <h3 class="font-display font-extrabold text-2xl text-white mt-0.5">Daftar Barang Bawaan</h3>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" @click="checkAll()"
                            class="px-4 py-2 rounded-full bg-white/10 hover:bg-white/20 text-xs font-bold text-white transition cursor-pointer">
                        Tandai Semua
                    </button>
                    <button type="button" @click="resetAll()"
                            class="px-4 py-2 rounded-full bg-white/10 hover:bg-white/20 text-xs font-bold text-white/70 transition cursor-pointer">
                        Reset
                    </button>
                </div>
            </div>

            <!-- Progress Bar -->
            <div class="space-y-2">
                <div class="flex justify-between text-xs text-white/80 font-bold">
                    <span>Kelengkapan Tas</span>
                    <span x-text="getCheckedCount() + ' / ' + allPackingIds.length + ' Item'"></span>
                </div>
                <div class="w-full bg-white/20 rounded-full h-3 overflow-hidden">
                    <div class="bg-brand-500 h-3 rounded-full transition-all duration-300"
                         :style="'width: ' + (allPackingIds.length ? Math.round((getCheckedCount() / allPackingIds.length) * 100) : 0) + '%'"></div>
                </div>
            </div>
        </div>

        <!-- Category Groups -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($packingGroups as $catName => $pItems): ?>
                <div class="bg-surface rounded-card border border-line p-5 shadow-soft space-y-3">
                    <div class="flex items-center gap-2 border-b border-line pb-3">
                        <span class="w-7 h-7 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-box"></i>
                        </span>
                        <h4 class="font-display font-bold text-sm text-ink"><?= esc($catName) ?></h4>
                    </div>

                    <div class="space-y-2">
                        <?php foreach ($pItems as $item): ?>
                            <div class="flex items-center justify-between p-2 rounded-xl hover:bg-canvas transition group">
                                <label class="flex items-center gap-3 cursor-pointer select-none flex-1 min-w-0">
                                    <input type="checkbox" @change="togglePacking('<?= esc($item['id']) ?>')"
                                           :checked="!!packingDone['<?= esc($item['id']) ?>']"
                                           class="w-4 h-4 rounded text-brand-500 focus:ring-brand-500 border-line">
                                    <span class="text-xs font-medium text-ink truncate"
                                          :class="packingDone['<?= esc($item['id']) ?>'] ? 'line-through text-ink-faint' : ''">
                                        <?= esc($item['item_name']) ?>
                                    </span>
                                </label>
                                <div class="flex items-center gap-1 opacity-0 group-hover:opacity-100 transition shrink-0 ml-2">
                                    <button type="button" @click="openEditPacking(<?= $item['id'] ?>, '<?= esc(addslashes($item['item_name'])) ?>', '<?= esc(addslashes($item['category'] ?? $catName)) ?>')"
                                            class="p-1 text-ink-faint hover:text-brand-600 rounded text-xs" title="Edit Barang">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <form action="<?= site_url('/trips/' . $trip['id'] . '/packing/' . $item['id'] . '/delete') ?>" method="post"
                                          onsubmit="return confirm('Hapus barang ini dari daftar bawaan?');" class="inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="p-1 text-ink-faint hover:text-danger-500 rounded text-xs cursor-pointer" title="Hapus Barang">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Add New Packing Item Form Card -->
        <div class="bg-surface rounded-card border border-line p-5 shadow-soft space-y-3">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-plus-circle text-brand-500 text-sm"></i>
                <h4 class="font-bold text-sm text-ink">Tambah Barang ke Daftar Bawaan</h4>
            </div>
            <form action="<?= site_url('/trips/' . $trip['id'] . '/packing') ?>" method="post" class="flex flex-col sm:flex-row gap-3 items-center">
                <?= csrf_field() ?>
                <input type="text" name="item_name" required placeholder="Contoh: Kamera mirrorless + baterai cadangan (2 pcs)..."
                       class="w-full sm:flex-1 px-4 py-2.5 bg-canvas border border-line rounded-field text-xs text-ink focus:outline-none focus:border-brand-500">
                <select name="category" class="w-full sm:w-48 px-3 py-2.5 bg-canvas border border-line rounded-field text-xs text-ink focus:outline-none focus:border-brand-500 font-medium">
                    <option value="Pakaian">Pakaian</option>
                    <option value="Kesehatan">Kesehatan & P3K</option>
                    <option value="Elektronik">Elektronik</option>
                    <option value="Dokumen">Dokumen & Uang</option>
                    <option value="Perlengkapan">Perlengkapan Khusus</option>
                    <option value="Aksesoris">Aksesoris</option>
                    <option value="Umum">Umum / Lainnya</option>
                </select>
                <button type="submit" class="w-full sm:w-auto px-5 py-2.5 bg-brand-500 hover:bg-brand-600 text-white rounded-field font-bold text-xs transition shadow-soft flex items-center justify-center gap-1.5 shrink-0 cursor-pointer">
                    <i class="fa-solid fa-plus"></i>
                    <span>Tambah</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Tab 5: Spending Breakdown -->
    <div x-show="tab === 'spending'" class="space-y-6">
        <div class="bg-surface rounded-card border border-line p-6 sm:p-8 shadow-soft space-y-6">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-brand-600">Kalkulasi Pengeluaran</span>
                <h3 class="font-display font-extrabold text-2xl text-ink mt-0.5">Rincian Anggaran Presisi</h3>
                <p class="text-xs text-ink-soft">Dihitung otomatis dari estimasi biaya aktivitas itinerary dan transaksi penginapan Anda.</p>
            </div>

            <!-- 3 Stat Cards Row -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="p-5 rounded-2xl bg-canvas border border-line">
                    <span class="text-[10px] text-ink-faint uppercase font-bold tracking-wider">Total Estimasi Biaya</span>
                    <p class="font-display font-extrabold text-2xl text-brand-600 mt-1 tabular-nums">
                        Rp <?= number_format($spendingTotal, 0, ',', '.') ?>
                    </p>
                </div>

                <div class="p-5 rounded-2xl bg-canvas border border-line">
                    <span class="text-[10px] text-ink-faint uppercase font-bold tracking-wider">Batas Anggaran Anda</span>
                    <p class="font-display font-extrabold text-2xl text-ink mt-1 tabular-nums">
                        Rp <?= number_format($budget, 0, ',', '.') ?>
                    </p>
                </div>

                <div class="p-5 rounded-2xl border <?= $isOverBudget ? 'bg-danger-50 border-danger-500/20' : 'bg-success-50 border-success-500/20' ?>">
                    <span class="text-[10px] uppercase font-bold tracking-wider <?= $isOverBudget ? 'text-danger-500' : 'text-success-500' ?>">
                        <?= $isOverBudget ? 'Melebihi Anggaran' : 'Sisa Anggaran Aman' ?>
                    </span>
                    <p class="font-display font-extrabold text-2xl mt-1 tabular-nums <?= $isOverBudget ? 'text-danger-500' : 'text-success-500' ?>">
                        Rp <?= number_format(abs($remainingBudget), 0, ',', '.') ?>
                    </p>
                </div>
            </div>

            <?php if ($isOverBudget && $canEdit): ?>
                <!-- Actionable Over-Budget Solver Panel -->
                <div class="p-5 rounded-2xl bg-danger-50 border border-danger-500/25 space-y-3">
                    <div class="flex items-start gap-3">
                        <i class="fa-solid fa-scale-balanced text-danger-500 text-lg mt-0.5"></i>
                        <div class="space-y-1">
                            <h4 class="font-display font-bold text-sm text-ink">Atasi Masalah Kelebihan Budget (Rp <?= number_format($overBudgetAmount, 0, ',', '.') ?>)</h4>
                            <p class="text-xs text-ink-soft">
                                Kelana dapat otomatis memangkas pos belanja opsional, menurunkan kelas penginapan, atau menyesuaikan skala anggaran agar trip kembali masuk budget tanpa menghilangkan esensi liburan.
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2.5 pt-1">
                        <form action="<?= site_url('/trips/' . $trip['id'] . '/budget/resolve') ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="mode" value="auto_balance">
                            <button type="submit" class="min-h-[42px] px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition shadow-sm flex items-center gap-2 cursor-pointer">
                                <i class="fa-solid fa-wand-magic-sparkles"></i>
                                <span>Otomatis Sesuaikan ke Budget (Rp <?= number_format($budget, 0, ',', '.') ?>)</span>
                            </button>
                        </form>
                        <form action="<?= site_url('/trips/' . $trip['id'] . '/budget/resolve') ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="mode" value="downgrade_lodging">
                            <button type="submit" class="min-h-[42px] px-4 py-2 rounded-xl bg-white hover:bg-amber-50 border border-line hover:border-brand-400 text-ink text-xs font-bold transition flex items-center gap-2 cursor-pointer">
                                <i class="fa-solid fa-hotel text-brand-600"></i>
                                <span>Turunkan ke Penginapan Paling Hemat</span>
                            </button>
                        </form>
                        <form action="<?= site_url('/trips/' . $trip['id'] . '/budget/resolve') ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="mode" value="increase_budget">
                            <button type="submit" class="min-h-[42px] px-4 py-2 rounded-xl bg-white hover:bg-emerald-50 border border-line hover:border-success-500 text-success-600 text-xs font-bold transition flex items-center gap-2 cursor-pointer tabular-nums">
                                <i class="fa-solid fa-circle-plus"></i>
                                <span>Naikkan Batas Budget ke Rp <?= number_format($spendingTotal, 0, ',', '.') ?></span>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Destination Minimal Standard Reference -->
            <?php if (! empty($minDestTripBudget)): ?>
                <div class="p-4 rounded-2xl bg-canvas border border-line flex flex-wrap items-center justify-between gap-3 text-xs">
                    <span class="text-ink-soft">
                        Referensi Minimal Budget <?= esc($trip['destination']) ?> (Rp <?= number_format((int) ($minDestDailyBudget ?? 250000), 0, ',', '.') ?>/org/hr):
                        <strong class="text-ink tabular-nums">Rp <?= number_format((int) $minDestTripBudget, 0, ',', '.') ?></strong>
                    </span>
                    <button type="button" @click="tab = 'hotel'" class="font-bold text-brand-600 hover:underline cursor-pointer">
                        Kelola Penginapan & Transaksi &rarr;
                    </button>
                </div>
            <?php endif; ?>

            <!-- Spending Breakdown Per Category -->
            <div class="space-y-4 pt-4 border-t border-line">
                <h4 class="font-bold text-sm text-ink">Alokasi Biaya Per Kategori</h4>

                <div class="space-y-3">
                    <?php if (empty($spendingBreakdown)): ?>
                        <p class="text-xs text-ink-soft italic">Tidak ada rincian biaya khusus.</p>
                    <?php else: ?>
                        <?php foreach ($spendingBreakdown as $category => $amount): ?>
                            <?php
                                $percent = $spendingTotal > 0 ? round(($amount / $spendingTotal) * 100) : 0;
                            ?>
                            <div class="space-y-1.5">
                                <div class="flex justify-between items-center text-xs">
                                    <span class="font-bold text-ink capitalize"><?= esc($category) ?></span>
                                    <span class="font-bold text-brand-600 tabular-nums">Rp <?= number_format((float)$amount, 0, ',', '.') ?> (<?= $percent ?>%)</span>
                                </div>
                                <div class="w-full bg-canvas rounded-full h-2 overflow-hidden border border-line">
                                    <div class="bg-brand-500 h-2 rounded-full" style="width: <?= $percent ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab 6: Hotel & Transaksi Penginapan (Booking.com) -->
    <div x-show="tab === 'hotel'" class="space-y-6">
        <div class="bg-surface rounded-card border border-line p-6 sm:p-8 shadow-soft space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-line">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-brand-600">Transaksi & Rekomendasi Akomodasi</span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#003580] text-white">
                            <i class="fa-solid fa-hotel text-[9px]"></i> Booking.com Sync
                        </span>
                    </div>
                    <h3 class="font-display font-extrabold text-2xl text-ink mt-1">Penginapan di <?= esc($trip['destination']) ?></h3>
                    <?php
                        $hotelDisplayCheckout = strtotime((string) $trip['end_date']) <= strtotime((string) $trip['start_date'])
                            ? date('Y-m-d', strtotime((string) $trip['start_date'] . ' +' . $nightsCount . ' days'))
                            : (string) $trip['end_date'];
                    ?>
                    <p class="text-xs text-ink-soft mt-0.5">
                        Periode <span class="font-semibold text-ink"><?= date('d M Y', strtotime($trip['start_date'])) ?> - <?= date('d M Y', strtotime($hotelDisplayCheckout)) ?></span> (<strong class="text-ink tabular-nums"><?= $nightsCount ?> malam</strong>) · Sisa budget penginapan aman: <strong class="text-brand-700 tabular-nums">Rp <?= number_format($safeLodgingBudget, 0, ',', '.') ?></strong>.
                    </p>
                </div>
                <a href="<?= esc(\App\Libraries\Booking\BookingService::buildPropertyUrl('', (string) $trip['destination'], (string) $trip['start_date'], $hotelDisplayCheckout, (int) ($trip['people_count'] ?? 2))) ?>" target="_blank" rel="noopener"
                   class="min-h-[40px] inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#003580] hover:bg-[#00224f] text-white text-xs font-bold transition shadow-sm self-start sm:self-auto">
                    <span>Buka Booking.com</span>
                    <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                </a>
            </div>

            <?php if (! empty($activeBooking)): ?>
                <?php
                    $bkStatus = $activeBooking['status'] ?? 'pending_payment';
                    $bkIsPaid = in_array($bkStatus, ['paid', 'confirmed'], true);
                    $bkPropertyUrl = $activeBooking['property_url'] ?? \App\Libraries\Booking\BookingService::buildPropertyUrl(
                        (string) $activeBooking['hotel_name'],
                        (string) $trip['destination'],
                        (string) $activeBooking['checkin_date'],
                        (string) $activeBooking['checkout_date'],
                        (int) ($trip['people_count'] ?? 2),
                        (string) ($activeBooking['external_url'] ?? '')
                    );
                ?>
                <!-- Active Accommodation Transaction Card -->
                <div class="p-5 rounded-2xl border <?= ! empty($activeBooking['is_over_budget']) ? 'bg-danger-50 border-danger-500/30' : ($bkIsPaid ? 'bg-success-50 border-success-500/30' : 'bg-amber-50 border-amber-300') ?> space-y-3">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-white border border-line text-ink">
                                    Kode: <?= esc($activeBooking['booking_reference']) ?>
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider <?= ! empty($activeBooking['is_over_budget']) ? 'bg-danger-500 text-white' : ($bkIsPaid ? 'bg-success-500 text-white' : 'bg-amber-600 text-white') ?>">
                                    <?= $bkIsPaid ? (! empty($activeBooking['is_over_budget']) ? 'Terkonfirmasi (Over Budget)' : 'Terkonfirmasi di Booking.com') : (! empty($activeBooking['is_over_budget']) ? 'Menunggu Booking.com (Over Budget)' : 'Menunggu Transaksi di Booking.com') ?>
                                </span>
                            </div>
                            <h4 class="font-display font-extrabold text-base text-ink"><?= esc($activeBooking['hotel_name']) ?></h4>
                            <p class="text-xs text-ink-soft">
                                <?= esc($activeBooking['room_type'] ?? 'Standard Room') ?> · <?= esc($activeBooking['nights']) ?> malam @ Rp <?= number_format((int) $activeBooking['price_per_night'], 0, ',', '.') ?>/malam = <strong class="text-ink tabular-nums">Total Rp <?= number_format((int) $activeBooking['total_price'], 0, ',', '.') ?></strong>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a href="<?= esc($bkPropertyUrl) ?>" target="_blank" rel="noopener"
                               class="min-h-[40px] px-4 py-2 rounded-xl bg-[#003580] hover:bg-[#00224f] text-white text-xs font-bold transition flex items-center gap-1.5 shadow-sm">
                                <i class="fa-solid fa-hotel text-[11px]"></i>
                                <span><?= $bkIsPaid ? 'Lihat Properti di Booking.com' : 'Lanjutkan Pembayaran di Booking.com' ?></span>
                                <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                            </a>
                            <a href="<?= site_url('/trips/' . $trip['id'] . '/lodging') ?>"
                               class="min-h-[40px] px-3.5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition flex items-center gap-1.5 shadow-sm">
                                <i class="fa-solid <?= $bkIsPaid ? 'fa-ticket' : 'fa-sliders' ?> text-[11px]"></i>
                                <span><?= $bkIsPaid ? 'Dashboard &amp; Bukti Booking' : 'Dashboard Penginapan' ?></span>
                            </a>
                            <?php if ($canEdit): ?>
                                <form action="<?= site_url('/trips/' . $trip['id'] . '/lodging/cancel') ?>" method="post"
                                      onsubmit="return confirm('Batalkan transaksi penginapan ini dan hapus dari rincian biaya?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="min-h-[40px] px-4 py-2 rounded-xl bg-white hover:bg-danger-50 border border-line text-danger-500 text-xs font-bold transition cursor-pointer">
                                        Batalkan Penginapan
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (! empty($activeBooking['is_over_budget']) && $canEdit): ?>
                        <div class="pt-3 border-t border-danger-500/20 flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-semibold text-danger-500">Pilihan hotel ini melebihi alokasi budget Anda. Anda bisa langsung downgrade ke hotel lebih hemat:</span>
                            <form action="<?= site_url('/trips/' . $trip['id'] . '/budget/resolve') ?>" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="mode" value="downgrade_lodging">
                                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-danger-500 hover:bg-red-700 text-white font-bold text-xs cursor-pointer">
                                    Turunkan ke Hotel Termurah Sekarang
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (empty($hotels)): ?>
                <div class="text-center py-12 bg-canvas rounded-2xl border border-line p-6">
                    <div class="w-12 h-12 rounded-full bg-brand-50 text-brand-500 flex items-center justify-center mx-auto mb-3">
                        <i class="fa-solid fa-bed text-xl"></i>
                    </div>
                    <h4 class="font-bold text-sm text-ink mb-1">Telusuri Hotel Terverifikasi di Booking.com</h4>
                    <p class="text-xs text-ink-soft max-w-md mx-auto mb-4">
                        Daftar hotel otomatis sedang tidak tersedia untuk <?= esc($trip['destination']) ?>. Buka pencarian Booking.com resmi di bawah (tanggal &amp; jumlah tamu sudah terisi) agar transaksi tetap ke properti valid.
                    </p>
                    <a href="<?= esc(\App\Libraries\Booking\BookingService::buildPropertyUrl('', (string) $trip['destination'], (string) $trip['start_date'], $hotelDisplayCheckout, (int) ($trip['people_count'] ?? 2))) ?>" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#003580] hover:bg-[#00224f] text-white rounded-full text-xs font-bold transition">
                        <span>Cari Hotel Valid di <?= esc($trip['destination']) ?> (Booking.com)</span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
                    </a>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    <?php foreach ($hotels as $hotel): ?>
                        <?php
                            $nightlyPrice = (int) ($hotel['price'] ?? 0);
                            $totalStayPrice = (int) ($hotel['total_stay_price'] ?? ($nightlyPrice * $nightsCount));
                            $fitsBudget = (bool) ($hotel['fits_budget'] ?? true);
                            $overAmt = (int) ($hotel['over_budget_amount'] ?? 0);
                            $isSelectedHotel = ! empty($activeBooking) && $activeBooking['hotel_name'] === $hotel['name'];
                        ?>
                        <div class="bg-canvas rounded-2xl border <?= $isSelectedHotel ? 'border-success-500 ring-2 ring-success-500/20' : ($fitsBudget ? 'border-line hover:border-brand-300' : 'border-amber-300/80') ?> overflow-hidden shadow-soft hover:shadow-lift transition flex flex-col justify-between group">
                            <div>
                                <!-- Hotel Image -->
                                <div class="relative aspect-video w-full overflow-hidden bg-stone-200">
                                    <img src="<?= esc($hotel['image_url']) ?>" alt="<?= esc($hotel['name']) ?>"
                                         class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                                         onerror="this.onerror=null; this.src='<?= base_url('img/destinations/yogyakarta.jpg') ?>'">

                                    <!-- Top-Left Budget Fit Pill -->
                                    <div class="absolute top-3 left-3 px-2.5 py-1 rounded-lg text-[10px] font-extrabold uppercase tracking-wider shadow-md <?= $fitsBudget ? 'bg-success-500 text-white' : 'bg-danger-500 text-white' ?>">
                                        <?= $fitsBudget ? 'Sesuai Budget' : ('Over Budget +' . number_format($overAmt / 1000, 0) . 'rb') ?>
                                    </div>

                                    <?php if (! empty($hotel['review_score'])): ?>
                                        <div class="absolute top-3 right-3 bg-[#003580] text-white px-2.5 py-1 rounded-lg text-xs font-bold flex items-center gap-1 shadow-md">
                                            <i class="fa-solid fa-star text-amber-400 text-[10px]"></i>
                                            <span><?= number_format((float) $hotel['review_score'], 1) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Hotel Content -->
                                <div class="p-5 space-y-2">
                                    <h4 class="font-bold text-sm text-ink line-clamp-1 group-hover:text-brand-600 transition" title="<?= esc($hotel['name']) ?>">
                                        <?= esc($hotel['name']) ?>
                                    </h4>

                                    <?php if (! empty($hotel['location'])): ?>
                                        <p class="text-xs text-ink-soft flex items-center gap-1.5 line-clamp-1">
                                            <i class="fa-solid fa-location-dot text-brand-500 text-[11px] shrink-0"></i>
                                            <span class="truncate"><?= esc($hotel['location']) ?></span>
                                        </p>
                                    <?php endif; ?>

                                    <?php if (! empty($hotel['room_type'])): ?>
                                        <p class="text-xs text-ink-soft flex items-center gap-1.5 line-clamp-1">
                                            <i class="fa-solid fa-bed text-ink-faint text-[11px] shrink-0"></i>
                                            <span class="truncate"><?= esc($hotel['room_type']) ?></span>
                                        </p>
                                    <?php endif; ?>

                                    <?php if (! empty($hotel['review_count'])): ?>
                                        <p class="text-[11px] text-ink-faint">
                                            <i class="fa-regular fa-comment-dots mr-1"></i><?= number_format((int)$hotel['review_count']) ?> ulasan tamu
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="p-5 pt-0 space-y-3">
                                <div class="pt-3 border-t border-line flex items-end justify-between gap-2">
                                    <div>
                                        <span class="text-[10px] text-ink-faint block uppercase tracking-wider">Tarif / Total <?= $nightsCount ?> Malam</span>
                                        <span class="font-bold text-sm text-brand-600 block tabular-nums"><?= esc($hotel['price_string']) ?></span>
                                        <span class="text-[11px] font-semibold text-ink-soft tabular-nums">Total: Rp <?= number_format($totalStayPrice, 0, ',', '.') ?></span>
                                    </div>
                                    <a href="<?= esc($hotel['link']) ?>" target="_blank" rel="noopener"
                                       class="min-h-[38px] px-3 py-1.5 rounded-xl bg-[#003580] hover:bg-[#00224f] text-white text-xs font-bold transition flex items-center gap-1.5 shadow-sm shrink-0">
                                        <span>Booking</span>
                                        <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i>
                                    </a>
                                </div>

                                <?php if ($canEdit && $nightlyPrice > 0): ?>
                                    <form action="<?= site_url('/trips/' . $trip['id'] . '/lodging/book') ?>" method="post"
                                          <?= ! $fitsBudget ? 'onsubmit="return confirm(\'Peringatan: Hotel ini akan mendorong total biaya melewati anggaran Anda sebesar Rp ' . number_format($overAmt, 0, ',', '.') . '. Tetap pilih dan aktifkan mitigasi Worst Case?\')"' : '' ?>>
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="hotel_name" value="<?= esc($hotel['name']) ?>">
                                        <input type="hidden" name="price_per_night" value="<?= $nightlyPrice ?>">
                                        <input type="hidden" name="location" value="<?= esc($hotel['location'] ?? $trip['destination']) ?>">
                                        <input type="hidden" name="room_type" value="<?= esc($hotel['room_type'] ?? 'Standard Room') ?>">
                                        <input type="hidden" name="external_url" value="<?= esc($hotel['link'] ?? '') ?>">
                                        <?php if (! $fitsBudget): ?>
                                            <input type="hidden" name="confirm_over_budget" value="1">
                                        <?php endif; ?>
                                        <button type="submit"
                                                class="w-full min-h-[40px] px-3 py-2 rounded-xl text-xs font-bold transition cursor-pointer flex items-center justify-center gap-1.5 <?= $isSelectedHotel ? 'bg-success-500 text-white' : ($fitsBudget ? 'bg-brand-600 hover:bg-brand-700 text-white shadow-sm' : 'bg-white border border-danger-500/40 text-danger-500 hover:bg-danger-50') ?>">
                                            <i class="fa-solid <?= $isSelectedHotel ? 'fa-circle-check' : 'fa-receipt' ?>"></i>
                                            <span><?= $isSelectedHotel ? 'Dipilih Sebagai Penginapan Aktif' : ($fitsBudget ? 'Pilih & Lanjut ke Booking.com' : 'Pilih (Over-Budget · via Booking.com)') ?></span>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if (! empty($bookingHistory) && count($bookingHistory) > 1): ?>
                    <div class="pt-4 border-t border-line space-y-2">
                        <h4 class="font-bold text-xs uppercase tracking-wider text-ink-soft">Riwayat Transaksi Penginapan</h4>
                        <div class="space-y-1.5">
                            <?php foreach ($bookingHistory as $bh): ?>
                                <div class="px-3.5 py-2 rounded-xl bg-canvas border border-line flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <span class="font-semibold text-ink"><?= esc($bh['booking_reference']) ?> - <?= esc($bh['hotel_name']) ?></span>
                                    <div class="flex items-center gap-2">
                                        <span class="tabular-nums font-bold text-ink-soft">Rp <?= number_format((int) $bh['total_price'], 0, ',', '.') ?></span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= $bh['status'] === 'confirmed' ? 'bg-success-50 text-success-600' : 'bg-stone-200 text-ink-soft' ?>">
                                            <?= esc($bh['status']) ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="pt-4 border-t border-line flex items-center justify-between text-xs text-ink-faint">
                    <p><i class="fa-solid fa-circle-info mr-1 text-brand-500"></i> Pemilihan penginapan otomatis menghitung total biaya menginap dan memperbarui rincian Spending trip Anda.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- AI Revision Preview Modal -->
    <div x-show="revisionModal" x-transition x-cloak
         class="fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4">
        <div class="bg-surface rounded-card border border-line max-w-lg w-full p-6 shadow-lift space-y-4"
             @click.outside="revisionModal = false">
            <div class="flex justify-between items-center border-b border-line pb-3">
                <h3 class="font-display font-bold text-lg text-ink">Revisi Cerdas AI</h3>
                <button type="button" @click="revisionModal = false" class="text-ink-faint hover:text-ink text-lg">&times;</button>
            </div>

            <p class="text-xs text-ink-soft">
                Ketik instruksi revisi spesifik. Hasil akan ditampilkan sebagai pratinjau terlebih dahulu dan tidak langsung menimpa rencana Anda.
            </p>

            <textarea x-model="revisionPrompt" rows="3" placeholder="Contoh: Buat hari kedua lebih santai, kurangi aktivitas fisik..."
                      class="w-full p-3 bg-canvas border border-line rounded-field text-xs text-ink focus:ring-2 focus:ring-brand-500"></textarea>

            <div x-show="revisionError" class="text-xs text-danger-500 font-semibold" x-text="revisionError"></div>

            <!-- Preview Card if ready -->
            <div x-show="revisionPreview" class="p-4 rounded-2xl bg-brand-50 border border-brand-200 space-y-2 text-xs">
                <p class="font-bold text-brand-900">Ringkasan Revisi Baru:</p>
                <p class="italic text-ink-soft" x-text="revisionPreview?.data?.summary"></p>
                <form action="<?= site_url('/trips/' . $trip['id'] . '/revision/apply') ?>" method="post" class="pt-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="revised_json" :value="JSON.stringify(revisionPreview?.data)">
                    <button type="submit" class="w-full py-2.5 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-sm">
                        Terima & Simpan Sebagai Versi Baru
                    </button>
                </form>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="revisionModal = false" class="px-4 py-2 border border-line text-xs font-bold rounded-full text-ink-soft hover:bg-canvas">
                    Batal
                </button>
                <button type="button" @click="requestRevision()" :disabled="revisionLoading || !revisionPrompt.trim()"
                        class="px-5 py-2 bg-brand-500 hover:bg-brand-600 disabled:opacity-50 text-white font-bold text-xs rounded-full shadow-sm">
                    <span x-show="!revisionLoading">Kirim Revisi</span>
                    <span x-show="revisionLoading"><i class="fa-solid fa-spinner animate-spin mr-1"></i> Memproses...</span>
                </button>
            </div>
        </div>
    </div>

    <!-- SHARE TO FEED MODAL -->
    <div x-show="shareModal" x-transition x-cloak
         class="fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4">
        <div class="bg-surface rounded-card border border-line max-w-md w-full p-6 shadow-lift space-y-4"
             @click.outside="shareModal = false">
            <div class="flex justify-between items-center border-b border-line pb-3">
                <h3 class="font-display font-bold text-lg text-ink">Bagikan ke Feed Komunitas</h3>
                <button type="button" @click="shareModal = false" class="text-ink-faint hover:text-ink text-lg">&times;</button>
            </div>

            <form action="<?= site_url('/posts') ?>" method="post" enctype="multipart/form-data" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="trip_id" value="<?= $trip['id'] ?>">
                <input type="hidden" name="version_id" value="<?= $version['id'] ?>">

                <div>
                    <label class="block text-xs font-bold text-ink uppercase tracking-wider mb-1">Pesan / Cerita Liburan</label>
                    <textarea name="caption" rows="3" placeholder="Tuliskan cerita singkat tentang rencana liburan ini..."
                              class="w-full p-3 bg-canvas border border-line rounded-field text-xs text-ink"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-ink uppercase tracking-wider mb-1">Unggah Foto Momen Liburan (Opsional)</label>
                    <input type="file" name="media[]" accept="image/*,video/*" multiple
                           class="w-full text-xs text-ink file:mr-2 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 cursor-pointer">
                    <p class="text-[10px] text-ink-faint mt-1">Bisa pilih hingga 5 foto suasana atau destinasi trip.</p>
                </div>

                <div class="space-y-2 text-xs">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="hide_budget" value="1" class="rounded text-brand-500">
                        <span class="text-ink-soft">Sembunyikan nominal budget di feed</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="hide_dates" value="1" class="rounded text-brand-500">
                        <span class="text-ink-soft">Sembunyikan tanggal keberangkatan</span>
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="shareModal = false" class="px-4 py-2 border border-line text-xs font-bold rounded-full text-ink-soft">Batal</button>
                    <button type="submit" class="px-5 py-2 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-sm">
                        Bagikan Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Quick Map Modal for individual destination point -->
    <div x-show="mapModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
         x-transition>
        <div @click.outside="mapModal = false"
             class="bg-surface rounded-card border border-line shadow-lift max-w-2xl w-full p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-line pb-3">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-brand-500 text-white flex items-center justify-center text-xs shadow-xs">
                        <i class="fa-solid fa-location-dot"></i>
                    </span>
                    <div>
                        <h4 class="font-bold text-sm text-ink" x-text="mapModalLocation"></h4>
                        <p class="text-[11px] text-ink-faint"><?= esc($trip['destination']) ?>, Indonesia</p>
                    </div>
                </div>
                <button type="button" @click="mapModal = false" class="text-ink-faint hover:text-ink p-1 cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Embedded Google Map -->
            <div class="rounded-2xl overflow-hidden border border-line shadow-inner bg-canvas">
                <iframe :src="'https://maps.google.com/maps?q=' + encodeURIComponent(getMapQuery(mapModalLocation)) + '&t=&z=15&ie=UTF8&iwloc=&output=embed'"
                        class="w-full h-80 border-0"
                        loading="lazy"
                        allowfullscreen>
                </iframe>
            </div>

            <!-- Footer actions -->
            <div class="flex items-center justify-between pt-2">
                <a :href="'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(getMapQuery(mapModalLocation))"
                   target="_blank" rel="noopener noreferrer"
                   class="px-4 py-2 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-lift transition flex items-center gap-1.5">
                    <i class="fa-solid fa-diamond-turn-right text-xs"></i>
                    <span>Mulai Navigasi di Google Maps</span>
                    <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i>
                </a>

                <button type="button" @click="mapModal = false" class="px-4 py-2 border border-line text-ink-soft hover:bg-canvas rounded-full text-xs font-semibold cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- PUBLIC SHARE & VISIBILITY MODAL (Phase 2D - Wanderlog & Rhyme Style) -->
    <div x-show="publicShareModal" x-transition x-cloak
         class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-surface rounded-card border border-line max-w-md w-full p-6 shadow-lift space-y-5"
             @click.outside="publicShareModal = false">
            <div class="flex justify-between items-center border-b border-line pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-brand-50 text-brand-500 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-share-nodes"></i>
                    </div>
                    <h4 class="font-display font-extrabold text-base text-ink">Bagikan Rencana Liburan</h4>
                </div>
                <button type="button" @click="publicShareModal = false" class="text-ink-faint hover:text-ink text-lg">&times;</button>
            </div>

            <!-- Public Toggle Switch -->
            <div class="p-4 rounded-2xl bg-canvas border border-line/80 flex items-center justify-between gap-4">
                <div>
                    <p class="font-display font-bold text-xs text-ink flex items-center gap-1.5">
                        <i class="fa-solid fa-earth-asia text-brand-500"></i>
                        <span>Akses Publik (Bisa Dilihat Siapa Saja)</span>
                    </p>
                    <p class="text-[11px] text-ink-soft mt-0.5">
                        Izinkan traveler lain melihat jadwal, cuaca, dan menyalin (fork) trip ini.
                    </p>
                </div>
                
                <form action="<?= site_url('/trips/' . $trip['id'] . '/visibility') ?>" method="POST">
                    <?= csrf_field() ?>
                    <button type="submit" class="px-4 py-1.5 rounded-full text-xs font-bold transition shadow-2xs <?= !empty($trip['is_public']) ? 'bg-emerald-500 text-white' : 'bg-surface border border-line text-ink-soft hover:bg-brand-50' ?>">
                        <?= !empty($trip['is_public']) ? 'Publik' : 'Privat' ?>
                    </button>
                </form>
            </div>

            <?php if (!empty($trip['is_public'])): ?>
                <!-- Share Link Box -->
                <div class="space-y-2">
                    <label class="block text-[11px] font-bold text-ink-faint uppercase tracking-wider">Tautan Publik Trip</label>
                    <div class="flex items-center gap-2">
                        <input type="text" readonly value="<?= site_url('/trips/' . $trip['id'] . '/public') ?>" id="shareUrlInput"
                               class="flex-1 px-3.5 py-2.5 rounded-2xl bg-canvas border border-line text-xs font-medium text-ink select-all focus:outline-none">
                        <button type="button" @click="copyShareLink()" class="px-4 py-2.5 rounded-2xl bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold transition flex items-center gap-1.5 shadow-soft shrink-0">
                            <i class="fa-solid" :class="linkCopied ? 'fa-check text-white' : 'fa-copy'"></i>
                            <span x-text="linkCopied ? 'Tersalin!' : 'Salin'"></span>
                        </button>
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <a href="<?= site_url('/trips/' . $trip['id'] . '/public') ?>" target="_blank"
                       class="flex-1 py-2 px-3 text-center rounded-full bg-canvas border border-line hover:border-brand-300 text-xs font-bold text-ink transition inline-flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-brand-500"></i>
                        <span>Lihat Tampilan Publik</span>
                    </a>
                </div>
            <?php else: ?>
                <div class="p-3 rounded-2xl bg-amber-50 border border-amber-200/80 text-amber-800 text-xs">
                    <i class="fa-solid fa-lock mr-1.5 text-amber-600"></i>
                    <span>Trip ini saat ini berstatus <strong>Privat</strong>. Klik tombol &ldquo;Privat&rdquo; di atas untuk menjadikannya publik agar tautan share dapat diakses.</span>
                </div>
            <?php endif; ?>

            <!-- Share to Feed Option -->
            <div class="pt-3 border-t border-line flex items-center justify-between">
                <span class="text-xs text-ink-soft">Ingin membagikan ke lini masa Kelana?</span>
                <button type="button" @click="publicShareModal = false; shareModal = true" class="text-xs font-bold text-brand-600 hover:underline">
                    Buka Feed Share &rarr;
                </button>
            </div>
        </div>
    </div>

    <!-- TAMBAH AKTIVITAS MANUAL MODAL (Phase 2C - Wanderlog & Rhyme Style) -->
    <div x-show="addActModal" x-transition x-cloak
         class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-surface rounded-card border border-line max-w-md w-full p-6 shadow-lift space-y-4"
             @click.outside="addActModal = false">
            <div class="flex justify-between items-center border-b border-line pb-2">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-plus-circle text-brand-500 text-sm"></i>
                    <h4 class="font-bold text-sm text-ink">Tambah Aktivitas Kustom</h4>
                </div>
                <button type="button" @click="addActModal = false" class="text-ink-faint hover:text-ink text-lg">&times;</button>
            </div>

            <form action="<?= site_url('/trips/' . $trip['id'] . '/itinerary/add') ?>" method="POST" class="space-y-3.5">
                <?= csrf_field() ?>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-ink mb-1">Hari Ke-</label>
                        <select name="day" x-model="addActDay" class="w-full px-3 py-2 bg-canvas border border-line rounded-field text-xs text-ink font-semibold">
                            <?php foreach (array_keys($days) as $dNum): ?>
                                <option value="<?= $dNum ?>">Hari Ke-<?= $dNum ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-ink mb-1">Jam / Waktu</label>
                        <input type="time" name="time" value="10:00" required class="w-full px-3 py-2 bg-canvas border border-line rounded-field text-xs text-ink font-semibold">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-ink mb-1">Nama Tempat / Aktivitas</label>
                    <input type="text" name="title" required placeholder="Contoh: Sunset di Pantai Melasti & Minum Es Kelapa"
                           class="w-full px-3.5 py-2.5 bg-canvas border border-line rounded-field text-xs text-ink placeholder:text-ink-faint">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-ink mb-1">Kategori</label>
                        <select name="category" class="w-full px-3 py-2 bg-canvas border border-line rounded-field text-xs text-ink font-semibold">
                            <option value="wisata">Wisata / Atraksi</option>
                            <option value="food">Kuliner / Makanan</option>
                            <option value="activity">Aktivitas / Olahraga</option>
                            <option value="transport">Transportasi</option>
                            <option value="shopping">Belanja / Oleh-oleh</option>
                            <option value="relaxation">Relaksasi / Hotel</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-ink mb-1">Perkiraan Biaya (Rp)</label>
                        <input type="number" name="estimated_cost" value="0" min="0" step="1000"
                               class="w-full px-3 py-2 bg-canvas border border-line rounded-field text-xs text-ink font-semibold">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-ink mb-1">Lokasi Spesifik</label>
                    <input type="text" name="location" value="<?= esc($trip['destination']) ?>" placeholder="Nama jalan, area, atau kota"
                           class="w-full px-3.5 py-2 bg-canvas border border-line rounded-field text-xs text-ink">
                </div>

                <div>
                    <label class="block text-xs font-bold text-ink mb-1">Catatan Tambahan (Opsional)</label>
                    <textarea name="notes" rows="2" placeholder="Tips tiket masuk, nomor kontak sewa, atau menu yang wajib dicoba..."
                              class="w-full px-3.5 py-2 bg-canvas border border-line rounded-field text-xs text-ink"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-line">
                    <button type="button" @click="addActModal = false" class="px-4 py-2 border border-line text-xs font-bold rounded-full text-ink-soft hover:bg-canvas">Batal</button>
                    <button type="submit" class="px-5 py-2 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-sm">Tambahkan ke Jadwal</button>
                </div>
            </form>
        </div>
    </div>

    <!-- EDIT AKTIVITAS MODAL (Phase 2C - Wanderlog & Rhyme Style) -->
    <div x-show="editActModal" x-transition x-cloak
         class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-surface rounded-card border border-line max-w-md w-full p-6 shadow-lift space-y-4"
             @click.outside="editActModal = false">
            <div class="flex justify-between items-center border-b border-line pb-2">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-pen text-brand-500 text-sm"></i>
                    <h4 class="font-bold text-sm text-ink">Edit Agenda Aktivitas</h4>
                </div>
                <button type="button" @click="editActModal = false" class="text-ink-faint hover:text-ink text-lg">&times;</button>
            </div>

            <form :action="'<?= site_url('/trips/' . $trip['id'] . '/itinerary/') ?>' + editActData.id + '/update'" method="POST" class="space-y-3.5">
                <?= csrf_field() ?>
                <div>
                    <label class="block text-xs font-bold text-ink mb-1">Nama Tempat / Aktivitas</label>
                    <input type="text" name="title" x-model="editActData.title" required
                           class="w-full px-3.5 py-2.5 bg-canvas border border-line rounded-field text-xs text-ink font-semibold">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-ink mb-1">Jam / Waktu</label>
                        <input type="time" name="time" x-model="editActData.time" required
                               class="w-full px-3 py-2 bg-canvas border border-line rounded-field text-xs text-ink font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-ink mb-1">Kategori</label>
                        <select name="category" x-model="editActData.category" class="w-full px-3 py-2 bg-canvas border border-line rounded-field text-xs text-ink font-semibold">
                            <option value="wisata">Wisata / Atraksi</option>
                            <option value="food">Kuliner / Makanan</option>
                            <option value="activity">Aktivitas / Olahraga</option>
                            <option value="transport">Transportasi</option>
                            <option value="shopping">Belanja / Oleh-oleh</option>
                            <option value="relaxation">Relaksasi / Hotel</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-ink mb-1">Lokasi</label>
                        <input type="text" name="location" x-model="editActData.location"
                               class="w-full px-3 py-2 bg-canvas border border-line rounded-field text-xs text-ink">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-ink mb-1">Perkiraan Biaya (Rp)</label>
                        <input type="number" name="estimated_cost" x-model="editActData.estimated_cost" min="0" step="1000"
                               class="w-full px-3 py-2 bg-canvas border border-line rounded-field text-xs text-ink font-semibold">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-ink mb-1">Catatan Tambahan</label>
                    <textarea name="notes" x-model="editActData.notes" rows="2"
                              class="w-full px-3.5 py-2 bg-canvas border border-line rounded-field text-xs text-ink"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-line">
                    <button type="button" @click="editActModal = false" class="px-4 py-2 border border-line text-xs font-bold rounded-full text-ink-soft hover:bg-canvas">Batal</button>
                    <button type="submit" class="px-5 py-2 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-sm">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- EDIT PACKING ITEM MODAL -->
    <div x-show="editPackingModal" x-transition x-cloak
         class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-surface rounded-card border border-line max-w-sm w-full p-6 shadow-lift space-y-4"
             @click.outside="editPackingModal = false">
            <div class="flex justify-between items-center border-b border-line pb-2">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-pen text-brand-500 text-xs"></i>
                    <h4 class="font-bold text-sm text-ink">Ubah Nama Barang</h4>
                </div>
                <button type="button" @click="editPackingModal = false" class="text-ink-faint hover:text-ink text-lg">&times;</button>
            </div>
            <form :action="'<?= site_url('/trips/' . $trip['id'] . '/packing/') ?>' + editPackingId + '/update'" method="post" class="space-y-4">
                <?= csrf_field() ?>
                <div>
                    <label class="block text-xs font-bold text-ink mb-1">Nama Perlengkapan / Barang</label>
                    <input type="text" name="item_name" x-model="editPackingName" required
                           class="w-full px-4 py-2.5 bg-canvas border border-line rounded-field text-xs text-ink focus:outline-none focus:border-brand-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-ink mb-1">Kategori</label>
                    <select name="category" x-model="editPackingCat" class="w-full px-3 py-2 bg-canvas border border-line rounded-field text-xs text-ink focus:outline-none focus:border-brand-500 font-medium">
                        <option value="Pakaian">Pakaian</option>
                        <option value="Kesehatan">Kesehatan & P3K</option>
                        <option value="Elektronik">Elektronik</option>
                        <option value="Dokumen">Dokumen & Uang</option>
                        <option value="Perlengkapan">Perlengkapan Khusus</option>
                        <option value="Aksesoris">Aksesoris</option>
                        <option value="Umum">Umum / Lainnya</option>
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editPackingModal = false" class="px-4 py-2 border border-line text-xs font-bold rounded-full text-ink-soft hover:bg-canvas">Batal</button>
                    <button type="submit" class="px-5 py-2 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-full shadow-sm">Simpan</button>
                </div>
            </form>
        </div>
    </div>

</div>

<!-- SortableJS CDN for Wanderlog-style drag & drop -->
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>

<script>
function tripDetail() {
    return {
        tab: 'itinerary',
        activeDay: 1,
        activeMapLocation: '<?= esc(addslashes($trip['destination'])) ?>',
        mapModal: false,
        mapModalLocation: '',
        revisionModal: false,
        shareModal: false,
        publicShareModal: false,
        linkCopied: false,
        addActModal: false,
        addActDay: 1,
        editActModal: false,
        editActData: { id: 0, title: '', time: '09:00', location: '', category: 'wisata', estimated_cost: 0, notes: '' },
        editPackingModal: false,
        editPackingId: null,
        editPackingName: '',
        editPackingCat: '',
        revisionPrompt: '',
        revisionLoading: false,
        revisionPreview: null,
        revisionError: '',

        init() {
            const hashMap = { '#hotel': 'hotel', '#spending': 'spending', '#worst_case': 'worst_case', '#packing': 'packing', '#map': 'map', '#itinerary': 'itinerary' };
            if (window.location.hash && hashMap[window.location.hash]) {
                this.tab = hashMap[window.location.hash];
            }
            this.$nextTick(() => {
                this.initSortables();
            });
            this.$watch('activeDay', () => {
                this.$nextTick(() => {
                    this.initSortables();
                });
            });
        },

        initSortables() {
            if (typeof Sortable === 'undefined') return;
            document.querySelectorAll('.sortable-timeline').forEach(el => {
                if (el._sortableInit) return;
                el._sortableInit = true;
                new Sortable(el, {
                    handle: '.handle',
                    animation: 180,
                    ghostClass: 'opacity-40',
                    chosenClass: 'bg-brand-50/70',
                    onEnd: (evt) => {
                        const day = el.dataset.day;
                        const items = [];
                        el.querySelectorAll('.sortable-item').forEach((itemEl, idx) => {
                            items.push({
                                id: itemEl.dataset.id,
                                day: day,
                                sort_order: idx
                            });
                        });
                        fetch('<?= site_url('/trips/' . $trip['id'] . '/reorder') ?>', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
                            },
                            body: JSON.stringify({ items: items })
                        });
                    }
                });
            });
        },

        copyShareLink() {
            const input = document.getElementById('shareUrlInput');
            if (input) {
                navigator.clipboard.writeText(input.value);
                this.linkCopied = true;
                setTimeout(() => { this.linkCopied = false; }, 3000);
            }
        },

        openAddActivity(day) {
            this.addActDay = day;
            this.addActModal = true;
        },

        openEditActivity(act) {
            this.editActData = {
                id: act.id,
                title: act.title || '',
                time: (act.time || '09:00').substring(0, 5),
                location: act.location || '',
                category: act.category || 'wisata',
                estimated_cost: act.estimated_cost || 0,
                notes: act.notes || ''
            };
            this.editActModal = true;
        },

        openEditPacking(id, name, cat) {
            this.editPackingId = id;
            this.editPackingName = name;
            this.editPackingCat = cat;
            this.editPackingModal = true;
        },

        openMapModal(loc) {
            this.mapModalLocation = loc;
            this.mapModal = true;
        },
        selectMapLocation(loc) {
            this.activeMapLocation = loc;
        },
        getMapQuery(loc) {
            if (!loc) return '<?= esc(addslashes($trip['destination'])) ?>';
            const dest = '<?= esc(addslashes($trip['destination'])) ?>';
            if (loc.toLowerCase().includes(dest.toLowerCase())) {
                return loc;
            }
            return loc + ', ' + dest;
        },

        allPackingIds: <?= json_encode(array_values(array_map('strval', $allPackingIds))) ?>,
        packingDone: (function() {
            try {
                return JSON.parse(localStorage.getItem('kelana_packing_<?= $trip['id'] ?>') || '{}');
            } catch(e) { return {}; }
        })(),
        savePackingState() {
            try {
                localStorage.setItem('kelana_packing_<?= $trip['id'] ?>', JSON.stringify(this.packingDone));
            } catch(e) {}
        },
        togglePacking(id) {
            const strId = String(id);
            const next = { ...this.packingDone };
            next[strId] = !next[strId];
            this.packingDone = next;
            this.savePackingState();
        },
        checkAll() {
            const next = { ...this.packingDone };
            this.allPackingIds.forEach(id => { next[String(id)] = true; });
            this.packingDone = next;
            this.savePackingState();
        },
        resetAll() {
            const next = { ...this.packingDone };
            this.allPackingIds.forEach(id => { next[String(id)] = false; });
            this.packingDone = next;
            this.savePackingState();
        },
        getCheckedCount() {
            return this.allPackingIds.filter(id => !!this.packingDone[String(id)]).length;
        },

        requestRevision() {
            if (!this.revisionPrompt.trim()) return;
            this.revisionLoading = true;
            this.revisionError = '';
            this.revisionPreview = null;

            let formData = new FormData();
            formData.append('instruction', this.revisionPrompt);
            formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

            fetch('<?= site_url('/trips/' . $trip['id'] . '/revision/preview') ?>', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                this.revisionLoading = false;
                if (data.success) {
                    this.revisionPreview = data;
                } else {
                    this.revisionError = data.error || 'Gagal memproses revisi.';
                }
            })
            .catch(err => {
                this.revisionLoading = false;
                this.revisionError = 'Terjadi kesalahan jaringan.';
            });
        }
    };
}
</script>
<?= $this->endSection() ?>

