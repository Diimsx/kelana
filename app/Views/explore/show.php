<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="space-y-10" x-data="{ reviewModal: false }">

    <!-- Top Hero Banner -->
    <div class="relative rounded-card overflow-hidden bg-ink text-white shadow-soft">
        <div class="relative h-80 sm:h-96 w-full">
            <img src="<?= base_url(esc($destination['photo'])) ?>"
                 alt="<?= esc($destination['name']) ?>"
                 class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-t from-ink via-ink/40 to-transparent"></div>
        </div>

        <div class="absolute bottom-0 inset-x-0 p-6 sm:p-10 space-y-4">
            <!-- Breadcrumbs & Badges -->
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <a href="<?= site_url('/explore') ?>" class="text-white/80 hover:text-white transition flex items-center gap-1">
                    <i class="fa-solid fa-arrow-left text-[10px]"></i>
                    <span>Semua Destinasi</span>
                </a>
                <span class="text-white/40">&bull;</span>
                <span class="px-2.5 py-0.5 rounded-full bg-white/20 backdrop-blur-md text-white font-bold text-[11px]">
                    <?= esc($destination['region']) ?>
                </span>
                <span class="px-2.5 py-0.5 rounded-full bg-brand-500 text-white font-bold text-[11px] uppercase">
                    <?= esc($destination['category']) ?>
                </span>
            </div>

            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="space-y-2 max-w-2xl">
                    <h1 class="font-display font-extrabold text-3xl sm:text-5xl text-white tracking-tight">
                        <?= esc($destination['name']) ?>
                    </h1>

                    <p class="text-white/90 text-sm sm:text-base leading-relaxed">
                        <?= esc($destination['tagline']) ?>
                    </p>

                    <?php
                        $gPlace          = $destination['google_place'] ?? null;
                        $communityCount  = (int) ($breakdown['total'] ?? 0);
                        $communityAvg    = $communityCount > 0 ? (float) ($breakdown['avg'] ?? 0) : 0.0;
                        $hasGoogleRating = ! empty($gPlace['is_verified']) && ! empty($gPlace['rating']);
                    ?>

                    <!-- Rating summary in hero -->
                    <div class="flex flex-wrap items-center gap-3 pt-1 text-xs">
                        <?php if ($hasGoogleRating): ?>
                            <a href="<?= esc($gPlace['google_maps_url']) ?>" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-600/90 hover:bg-emerald-600 text-white font-bold shadow-sm transition">
                                <i class="fa-brands fa-google text-[10px]"></i>
                                <span><?= number_format((float) $gPlace['rating'], 1) ?></span>
                                <?php if (! empty($gPlace['user_rating_count'])): ?>
                                    <span class="text-white/85 font-normal">(<?= number_format((int) $gPlace['user_rating_count'], 0, ',', '.') ?> ulasan Google)</span>
                                <?php endif; ?>
                            </a>
                        <?php endif; ?>
                        <a href="#reviews" class="inline-flex items-center gap-1.5 text-yellow-400 hover:underline font-extrabold text-sm">
                            <i class="fa-solid fa-star"></i>
                            <span><?= $communityCount > 0 ? number_format($communityAvg, 1) : '0.0' ?></span>
                            <span class="text-white/90 font-semibold text-xs ml-0.5">(<?= $communityCount ?> Ulasan Komunitas)</span>
                        </a>
                        <span class="text-white/70">&bull;</span>
                        <span class="text-brand-300 font-medium">
                            <i class="fa-solid fa-landmark text-xs mr-1"></i>
                            <?= esc($destination['object']) ?>
                        </span>
                    </div>
                </div>

                <!-- Call to action buttons -->
                <div class="flex flex-wrap sm:flex-nowrap items-center gap-3 shrink-0">
                    <?php if (auth()->loggedIn()): ?>
                        <form action="<?= site_url('/bookmarks/toggle') ?>" method="POST" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="place_name" value="<?= esc($destination['name']) ?>">
                            <input type="hidden" name="place_location" value="<?= esc($destination['region']) ?>">
                            <input type="hidden" name="destination_slug" value="<?= esc($destination['slug']) ?>">
                            <input type="hidden" name="category" value="<?= esc($destination['category'] ?? 'Wisata') ?>">
                            <button type="submit" class="px-5 py-3 rounded-full bg-white/20 backdrop-blur-md hover:bg-white/30 text-white text-xs font-bold transition flex items-center gap-2 border border-white/25 cursor-pointer">
                                <i class="fa-regular fa-bookmark"></i>
                                <span>Simpan</span>
                            </button>
                        </form>
                    <?php endif; ?>

                    <a href="#reviews"
                       class="px-5 py-3 rounded-full bg-white/20 backdrop-blur-md hover:bg-white/30 text-white text-xs font-bold transition flex items-center gap-2 border border-white/25">
                        <i class="fa-solid fa-pen-to-square"></i>
                        <span>Tulis Ulasan</span>
                    </a>

                    <a href="<?= site_url('/trips/new?destination=' . urlencode($destination['name'])) ?>"
                       class="min-h-[44px] px-6 py-3 rounded-full bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition shadow-lift flex items-center gap-2">
                        <i class="fa-solid fa-route" aria-hidden="true"></i>
                        <span>Rancang Liburan AI</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Facts Bar -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <?php $showMinDaily = \Config\Destinations::getMinBudgetPerDay((string) $destination['name']) ?: (int) ($destination['avg_cost_per_day'] ?? 250000); ?>
        <div class="bg-surface rounded-card p-4 sm:p-5 border border-line shadow-soft flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-full bg-brand-50 text-brand-500 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-wallet"></i>
            </div>
            <div>
                <span class="text-[10px] text-ink-faint font-semibold uppercase tracking-wider block">Minimal Budget / Org / Hari</span>
                <span class="text-xs sm:text-sm font-bold text-ink tabular-nums">Rp <?= number_format($showMinDaily, 0, ',', '.') ?></span>
            </div>
        </div>

        <div class="bg-surface rounded-card p-4 sm:p-5 border border-line shadow-soft flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-full bg-brand-50 text-brand-500 flex items-center justify-center text-lg shrink-0">
                <i class="fa-regular fa-sun"></i>
            </div>
            <div>
                <span class="text-[10px] text-ink-faint font-semibold uppercase tracking-wider block">Musim Terbaik</span>
                <span class="text-xs sm:text-sm font-bold text-ink"><?= esc($destination['best_season']) ?></span>
            </div>
        </div>

        <div class="bg-surface rounded-card p-4 sm:p-5 border border-line shadow-soft flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-full bg-brand-50 text-brand-500 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-map-location-dot"></i>
            </div>
            <div>
                <span class="text-[10px] text-ink-faint font-semibold uppercase tracking-wider block">Kawasan Wisata</span>
                <span class="text-xs sm:text-sm font-bold text-ink"><?= esc($destination['region']) ?></span>
            </div>
        </div>

        <div class="bg-surface rounded-card p-4 sm:p-5 border border-line shadow-soft flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-full bg-brand-50 text-brand-500 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-users"></i>
            </div>
            <div>
                <span class="text-[10px] text-ink-faint font-semibold uppercase tracking-wider block">Ulasan &amp; Minat</span>
                <?php if ($hasGoogleRating && ! empty($gPlace['user_rating_count'])): ?>
                    <span class="text-xs sm:text-sm font-bold text-ink">
                        <?= number_format((int) $gPlace['user_rating_count'], 0, ',', '.') ?> Google &bull; <?= $communityCount ?> Komunitas
                    </span>
                <?php else: ?>
                    <span class="text-xs sm:text-sm font-bold text-ink"><?= $communityCount ?> Ulasan Komunitas</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

        <!-- LEFT COLUMN (8 cols): Overview, Highlights, Tips, Reviews -->
        <div class="lg:col-span-8 space-y-8">

            <!-- Overview Section -->
            <div class="bg-surface rounded-card p-6 sm:p-8 border border-line shadow-soft space-y-4">
                <h2 class="font-display font-bold text-xl sm:text-2xl text-ink flex items-center gap-2">
                    <i class="fa-solid fa-book-open text-brand-500 text-lg"></i>
                    <span>Sekilas Tentang <?= esc($destination['name']) ?></span>
                </h2>

                <p class="text-ink-soft text-sm sm:text-base leading-relaxed">
                    <?= nl2br(esc($destination['description'])) ?>
                </p>
            </div>

            <!-- Highlights / Must-Visit Spots -->
            <?php if (!empty($destination['highlights_list'])): ?>
            <div class="bg-surface rounded-card p-6 sm:p-8 border border-line shadow-soft space-y-5">
                <div class="flex items-center justify-between">
                    <h2 class="font-display font-bold text-xl text-ink flex items-center gap-2">
                        <i class="fa-solid fa-star text-yellow-500 text-lg"></i>
                        <span>Daya Tarik & Aktivitas Unggulan</span>
                    </h2>
                    <span class="text-xs text-ink-faint font-medium">Top Rekomendasi</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <?php foreach ($destination['highlights_list'] as $idx => $hl): ?>
                        <div class="p-4 rounded-2xl bg-canvas border border-line/70 flex items-start gap-3 shadow-2xs">
                            <span class="w-6 h-6 rounded-full bg-brand-500 text-white flex items-center justify-center font-bold text-xs shrink-0 mt-0.5">
                                <?= $idx + 1 ?>
                            </span>
                            <span class="text-xs sm:text-sm font-medium text-ink leading-snug">
                                <?= esc($hl) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Travel Tips -->
            <?php if (!empty($destination['travel_tips_list'])): ?>
            <div class="bg-surface rounded-card p-6 sm:p-8 border border-line shadow-soft space-y-5">
                <h2 class="font-display font-bold text-xl text-ink flex items-center gap-2">
                    <i class="fa-solid fa-lightbulb text-brand-500 text-lg"></i>
                    <span>Tips Perjalanan & Rekomendasi Lokal</span>
                </h2>

                <div class="space-y-3">
                    <?php foreach ($destination['travel_tips_list'] as $tip): ?>
                        <div class="p-4 rounded-2xl bg-brand-50/50 border border-brand-200/60 flex items-start gap-3">
                            <i class="fa-solid fa-circle-check text-brand-500 text-sm mt-0.5 shrink-0"></i>
                            <p class="text-xs sm:text-sm text-ink-soft leading-relaxed">
                                <?= esc($tip) ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Google Places Verified: Wisata, Hotel & Kuliner (Request 2 & 4) -->
            <?php if (!empty($topWisata) || !empty($topHotels) || !empty($topKuliner)): ?>
            <div class="bg-surface rounded-card p-6 sm:p-8 border border-line shadow-soft space-y-6">
                <div class="flex items-center justify-between flex-wrap gap-2 border-b border-line pb-4">
                    <div>
                        <h2 class="font-display font-bold text-xl sm:text-2xl text-ink flex items-center gap-2">
                            <i class="fa-brands fa-google text-emerald-500 text-lg"></i>
                            <span>Spot Terverifikasi Google Maps di <?= esc($destination['name']) ?></span>
                        </h2>
                        <p class="text-xs text-ink-soft mt-1">Data live langsung dari Google Places API: objek wisata, penginapan favorit, dan kuliner autentik.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold uppercase">
                        Google Places Live
                    </span>
                </div>

                <!-- 1. Top Tempat Wisata -->
                <?php if (!empty($topWisata)): ?>
                <div class="space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-emerald-700 flex items-center gap-1.5">
                        <i class="fa-solid fa-mountain-sun"></i>
                        <span>Tempat Wisata & Daya Tarik Populer</span>
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <?php foreach ($topWisata as $w): ?>
                            <div class="p-4 rounded-2xl bg-canvas border border-line/80 border-l-4 border-l-emerald-500 hover:shadow-soft transition flex flex-col justify-between space-y-2">
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                            <?= esc($w['category'] ?: 'Wisata') ?>
                                        </span>
                                        <?php if ($w['is_open'] !== null): ?>
                                            <span class="text-[10px] font-bold <?= $w['is_open'] ? 'text-emerald-600' : 'text-rose-500' ?>">
                                                <?= $w['is_open'] ? '● Buka' : '● Tutup' ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <h4 class="font-bold text-sm text-ink line-clamp-1"><?= esc($w['name']) ?></h4>
                                    <?php if (!empty($w['rating'])): ?>
                                        <div class="flex items-center gap-1.5 text-xs">
                                            <span class="text-amber-500 font-bold flex items-center gap-1 text-[11px]">
                                                <i class="fa-solid fa-star text-[10px]"></i> <?= number_format((float) $w['rating'], 1) ?>
                                            </span>
                                            <?php if (!empty($w['user_rating_count'])): ?>
                                                <span class="text-ink-faint text-[10px]">(<?= number_format((int) $w['user_rating_count']) ?> ulasan)</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <p class="text-[11px] text-ink-soft line-clamp-1">
                                        <i class="fa-solid fa-location-dot text-brand-500 text-[10px] mr-1"></i><?= esc($w['address']) ?>
                                    </p>
                                </div>
                                <div class="pt-2 border-t border-line/60 flex items-center justify-between text-[11px]">
                                    <a href="<?= esc($w['google_maps_url']) ?>" target="_blank" rel="noopener noreferrer" class="font-bold text-brand-600 hover:text-brand-700 flex items-center gap-1">
                                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i> Google Maps
                                    </a>
                                    <a href="<?= site_url('/trips/new?destination=' . urlencode($destination['name'])) ?>" class="font-bold text-ink-soft hover:text-brand-600">
                                        + Jadwal Trip
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- 2. Top Hotel & Penginapan -->
                <?php if (!empty($topHotels)): ?>
                <div class="space-y-3 pt-3 border-t border-line/60">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-indigo-700 flex items-center gap-1.5">
                        <i class="fa-solid fa-hotel"></i>
                        <span>Hotel & Penginapan Rekomendasi</span>
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <?php foreach ($topHotels as $h): ?>
                            <div class="p-4 rounded-2xl bg-canvas border border-line/80 border-l-4 border-l-indigo-500 hover:shadow-soft transition flex flex-col justify-between space-y-2">
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-800 border border-indigo-200">
                                            <?= esc($h['category'] ?: 'Penginapan') ?>
                                        </span>
                                    </div>
                                    <h4 class="font-bold text-sm text-ink line-clamp-1"><?= esc($h['name']) ?></h4>
                                    <?php if (!empty($h['rating'])): ?>
                                        <div class="flex items-center gap-1.5 text-xs">
                                            <span class="text-amber-500 font-bold flex items-center gap-1 text-[11px]">
                                                <i class="fa-solid fa-star text-[10px]"></i> <?= number_format((float) $h['rating'], 1) ?>
                                            </span>
                                            <?php if (!empty($h['user_rating_count'])): ?>
                                                <span class="text-ink-faint text-[10px]">(<?= number_format((int) $h['user_rating_count']) ?> ulasan)</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <p class="text-[11px] text-ink-soft line-clamp-1">
                                        <i class="fa-solid fa-location-dot text-brand-500 text-[10px] mr-1"></i><?= esc($h['address']) ?>
                                    </p>
                                </div>
                                <div class="pt-2 border-t border-line/60 flex items-center justify-between text-[11px]">
                                    <a href="<?= esc($h['google_maps_url']) ?>" target="_blank" rel="noopener noreferrer" class="font-bold text-brand-600 hover:text-brand-700 flex items-center gap-1">
                                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i> Detail Lokasi
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- 3. Top Kuliner & Tempat Makan -->
                <?php if (!empty($topKuliner)): ?>
                <div class="space-y-3 pt-3 border-t border-line/60">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-amber-800 flex items-center gap-1.5">
                        <i class="fa-solid fa-utensils"></i>
                        <span>Kuliner Khas & Tempat Makan Autentik</span>
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <?php foreach ($topKuliner as $k): ?>
                            <div class="p-4 rounded-2xl bg-canvas border border-line/80 border-l-4 border-l-amber-500 hover:shadow-soft transition flex flex-col justify-between space-y-2">
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-200">
                                            <?= esc($k['category'] ?: 'Kuliner') ?>
                                        </span>
                                    </div>
                                    <h4 class="font-bold text-sm text-ink line-clamp-1"><?= esc($k['name']) ?></h4>
                                    <?php if (!empty($k['rating'])): ?>
                                        <div class="flex items-center gap-1.5 text-xs">
                                            <span class="text-amber-500 font-bold flex items-center gap-1 text-[11px]">
                                                <i class="fa-solid fa-star text-[10px]"></i> <?= number_format((float) $k['rating'], 1) ?>
                                            </span>
                                            <?php if (!empty($k['user_rating_count'])): ?>
                                                <span class="text-ink-faint text-[10px]">(<?= number_format((int) $k['user_rating_count']) ?> ulasan)</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <p class="text-[11px] text-ink-soft line-clamp-1">
                                        <i class="fa-solid fa-location-dot text-brand-500 text-[10px] mr-1"></i><?= esc($k['address']) ?>
                                    </p>
                                </div>
                                <div class="pt-2 border-t border-line/60 flex items-center justify-between text-[11px]">
                                    <a href="<?= esc($k['google_maps_url']) ?>" target="_blank" rel="noopener noreferrer" class="font-bold text-brand-600 hover:text-brand-700 flex items-center gap-1">
                                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i> Google Maps
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Reviews Section -->
            <div id="reviews" class="bg-surface rounded-card p-6 sm:p-8 border border-line shadow-soft space-y-8">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-line pb-6">
                    <div>
                        <h2 class="font-display font-extrabold text-2xl text-ink">Ulasan Komunitas Traveler</h2>
                        <p class="text-xs text-ink-faint mt-1">Ulasan nyata dan terverifikasi dari para pelancong yang telah mengunjungi <?= esc($destination['name']) ?>.</p>
                    </div>

                    <a href="#form-review"
                       class="inline-flex items-center gap-2 px-5 py-2.5 bg-brand-500 hover:bg-brand-600 text-white rounded-full text-xs font-bold transition shadow-soft shrink-0">
                        <i class="fa-solid fa-pen"></i>
                        <span>Tulis Ulasan Anda</span>
                    </a>
                </div>

                <!-- Rating Score & Breakdown Bar Chart -->
                <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-center p-6 bg-canvas rounded-2xl border border-line">
                    <!-- Left: Big Average Number (Community Reviews) -->
                    <div class="md:col-span-4 text-center md:border-r md:border-line/80 md:pr-6 space-y-1.5">
                        <span class="font-display font-black text-5xl text-brand-600 block">
                            <?= $communityCount > 0 ? number_format($communityAvg, 1) : '0.0' ?>
                        </span>
                        <div class="flex items-center justify-center gap-1 text-yellow-400 text-base">
                            <?php $stars = $communityCount > 0 ? round($communityAvg) : 0; ?>
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fa-solid fa-star <?= $i <= $stars ? 'text-yellow-400' : 'text-line' ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <p class="text-xs text-ink-faint">Berdasarkan <?= $communityCount ?> ulasan komunitas</p>
                        <?php if ($hasGoogleRating): ?>
                            <div class="pt-1">
                                <a href="<?= esc($gPlace['google_maps_url']) ?>" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold hover:bg-emerald-100 transition">
                                    <i class="fa-brands fa-google text-[9px]"></i>
                                    <span>Google: <?= number_format((float) $gPlace['rating'], 1) ?> (<?= number_format((int) ($gPlace['user_rating_count'] ?? 0), 0, ',', '.') ?> ulasan)</span>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Right: TripAdvisor-style Breakdown Bars -->
                    <div class="md:col-span-8 space-y-2 text-xs">
                        <?php for ($star = 5; $star >= 1; $star--): ?>
                            <?php
                                $cnt = $breakdown['counts'][$star] ?? 0;
                                $pct = $breakdown['percentages'][$star] ?? 0;
                            ?>
                            <div class="flex items-center gap-3">
                                <span class="w-12 font-bold text-ink-soft shrink-0"><?= $star ?> Bintang</span>
                                <div class="flex-1 h-3 rounded-full bg-line overflow-hidden">
                                    <div class="h-full bg-brand-500 rounded-full transition-all duration-500" style="width: <?= $pct ?>%"></div>
                                </div>
                                <span class="w-10 text-right text-ink-faint text-[11px] font-mono shrink-0"><?= $cnt ?></span>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- Review Submission Form -->
                <div id="form-review" class="p-6 bg-brand-50/40 rounded-2xl border border-brand-200/80 space-y-4">
                    <h3 class="font-display font-bold text-lg text-ink flex items-center gap-2">
                        <i class="fa-solid fa-comment-dots text-brand-500"></i>
                        <span>Bagikan Pengalaman Anda di <?= esc($destination['name']) ?></span>
                    </h3>

                    <?php if (auth()->loggedIn()): ?>
                        <form action="<?= site_url('/explore/' . $destination['slug'] . '/reviews') ?>" method="POST" class="space-y-4" x-data="{ userRating: <?= $userReview['rating'] ?? 5 ?> }">
                            <?= csrf_field() ?>

                            <!-- Star Rating Input -->
                            <div>
                                <label class="block text-xs font-bold text-ink uppercase tracking-wider mb-2">Berapa bintang untuk destinasi ini?</label>
                                <div class="flex items-center gap-2">
                                    <template x-for="r in [1, 2, 3, 4, 5]">
                                        <button type="button" @click="userRating = r"
                                                class="text-2xl transition hover:scale-125 focus:outline-none"
                                                :class="userRating >= r ? 'text-yellow-400' : 'text-neutral-300'">
                                            <i class="fa-solid fa-star"></i>
                                        </button>
                                    </template>
                                    <input type="hidden" name="rating" :value="userRating">
                                    <span class="text-xs font-bold text-brand-700 ml-2" x-text="userRating + ' dari 5 Bintang'"></span>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-ink uppercase tracking-wider mb-1.5">Judul Ulasan (Opsional)</label>
                                    <input type="text" name="title" value="<?= esc($userReview['title'] ?? old('title', '')) ?>"
                                           placeholder="Contoh: Sunset terindah sepanjang hidupku!"
                                           class="w-full px-4 py-2.5 bg-surface border border-line rounded-field text-ink text-xs focus:outline-none focus:border-brand-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-ink uppercase tracking-wider mb-1.5">Kapan Anda Berkunjung?</label>
                                    <input type="text" name="visit_date" value="<?= esc($userReview['visit_date'] ?? old('visit_date', date('F Y'))) ?>"
                                           placeholder="Contoh: Oktober 2026"
                                           class="w-full px-4 py-2.5 bg-surface border border-line rounded-field text-ink text-xs focus:outline-none focus:border-brand-500">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-ink uppercase tracking-wider mb-1.5">Ceritakan Ulasan Lengkap Anda</label>
                                <textarea name="body" rows="4" required minlength="10"
                                          placeholder="Bagikan tips menarik, spot foto terbaik, rekomendasi kuliner, atau hal yang perlu diwaspadai..."
                                          class="w-full px-4 py-3 bg-surface border border-line rounded-field text-ink text-xs focus:outline-none focus:border-brand-500 leading-relaxed"><?= esc($userReview['body'] ?? old('body', '')) ?></textarea>
                            </div>

                            <button type="submit"
                                    class="px-6 py-2.5 bg-brand-500 hover:bg-brand-600 text-white rounded-full text-xs font-bold transition shadow-soft flex items-center gap-2">
                                <i class="fa-solid fa-paper-plane"></i>
                                <span><?= $userReview ? 'Perbarui Ulasan' : 'Kirim Ulasan' ?></span>
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="p-6 bg-surface rounded-xl border border-line text-center space-y-3">
                            <p class="text-xs text-ink-soft">
                                Anda harus masuk terlebih dahulu untuk membagikan ulasan atau memberi suara pada ulasan traveler lain.
                            </p>
                            <a href="<?= site_url('/login') ?>" class="inline-flex items-center gap-1.5 px-5 py-2 bg-brand-500 hover:bg-brand-600 text-white font-bold rounded-full text-xs transition shadow-soft">
                                <i class="fa-solid fa-right-to-bracket text-xs"></i>
                                <span>Masuk ke Akun Anda</span>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Reviews Feed -->
                <?php if (empty($reviews)): ?>
                    <div class="text-center py-8 text-ink-faint text-xs">
                        <i class="fa-regular fa-comment-dots text-3xl mb-2 text-ink-faint/60 block"></i>
                        Belum ada ulasan untuk destinasi ini. Jadilah yang pertama memberikan ulasan!
                    </div>
                <?php else: ?>
                    <div class="space-y-5">
                        <?php foreach ($reviews as $rev): ?>
                            <div class="p-5 rounded-2xl bg-canvas border border-line/70 space-y-3">
                                <!-- Reviewer Header -->
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-3">
                                        <a href="<?= site_url('/u/' . $rev['username']) ?>" class="block shrink-0">
                                            <span class="w-9 h-9 rounded-full bg-brand-500 text-white flex items-center justify-center font-bold text-xs uppercase shadow-2xs">
                                                <?= esc(substr($rev['username'] ?? 'TR', 0, 2)) ?>
                                            </span>
                                        </a>

                                        <div>
                                            <a href="<?= site_url('/u/' . $rev['username']) ?>" class="font-bold text-xs text-ink hover:text-brand-600 transition block">
                                                <?= esc($rev['display_name'] ?? $rev['username']) ?>
                                            </a>
                                            <span class="text-[10px] text-ink-faint">
                                                Kunjungan: <?= esc($rev['visit_date'] ?? '2026') ?> &bull; <?= date('d M Y', strtotime($rev['created_at'])) ?>
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Rating Stars -->
                                    <div class="flex items-center gap-0.5 text-yellow-400 text-xs">
                                        <?php for ($s = 1; $s <= 5; $s++): ?>
                                            <i class="fa-solid fa-star <?= $s <= (int) $rev['rating'] ? 'text-yellow-400' : 'text-line' ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>

                                <!-- Title & Body -->
                                <?php if (!empty($rev['title'])): ?>
                                    <h4 class="font-bold text-sm text-ink leading-snug">
                                        <?= esc($rev['title']) ?>
                                    </h4>
                                <?php endif; ?>

                                <p class="text-xs text-ink-soft leading-relaxed">
                                    <?= nl2br(esc($rev['body'])) ?>
                                </p>

                                <!-- Helpful Vote Button -->
                                <div class="pt-2 flex items-center justify-between border-t border-line/40 text-xs">
                                    <span class="text-[10px] text-ink-faint">Ulasan ini membantu traveler lain?</span>

                                    <?php if (auth()->loggedIn()): ?>
                                        <button type="button"
                                                hx-post="<?= site_url('/reviews/' . $rev['id'] . '/vote') ?>"
                                                hx-swap="outerHTML"
                                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold transition <?= $rev['has_voted'] ? 'bg-brand-500 text-white' : 'bg-surface border border-line text-ink-soft hover:bg-brand-50' ?>">
                                            <i class="fa-<?= $rev['has_voted'] ? 'solid' : 'regular' ?> fa-thumbs-up"></i>
                                            <span>Membantu (<?= (int) $rev['helpful_count'] ?>)</span>
                                        </button>
                                    <?php else: ?>
                                        <a href="<?= site_url('/login') ?>" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-surface border border-line text-ink-soft hover:bg-brand-50">
                                            <i class="fa-regular fa-thumbs-up"></i>
                                            <span>Membantu (<?= (int) $rev['helpful_count'] ?>)</span>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- RIGHT COLUMN (4 cols): Sticky Planner Card & Nearby Destinations -->
        <div class="lg:col-span-4 space-y-6">

            <!-- Sticky CTA Card: Generate AI Itinerary for this destination -->
            <div class="bg-gradient-to-br from-brand-500 to-brand-600 rounded-card p-6 text-white shadow-lift space-y-4 sticky top-28">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-white/20 backdrop-blur-md flex items-center justify-center text-white text-lg">
                        <i class="fa-solid fa-wand-magic-sparkles"></i>
                    </div>
                    <div>
                        <span class="text-[10px] uppercase font-bold tracking-wider text-brand-200 block">AI Travel Planner</span>
                        <h3 class="font-display font-extrabold text-lg text-white">Rencanakan ke Sini</h3>
                    </div>
                </div>

                <p class="text-xs text-white/90 leading-relaxed">
                    Biarkan AI KELANA merancang jadwal harian, estimasi budget per pos, daftar bawaan (packing list), dan rencana darurat khusus ke <strong><?= esc($destination['name']) ?></strong>.
                </p>

                <div class="space-y-2 pt-1 text-xs">
                    <div class="flex items-center gap-2 text-white/90">
                        <i class="fa-solid fa-check text-brand-200"></i>
                        <span>Itinerary otomatis teroptimasi rute</span>
                    </div>
                    <div class="flex items-center gap-2 text-white/90">
                        <i class="fa-solid fa-check text-brand-200"></i>
                        <span>Integrasi Google Maps 100% Gratis</span>
                    </div>
                    <div class="flex items-center gap-2 text-white/90">
                        <i class="fa-solid fa-check text-brand-200"></i>
                        <span>Skenario darurat worst-case</span>
                    </div>
                </div>

                <a href="<?= site_url('/trips/new?destination=' . urlencode($destination['name'])) ?>"
                   class="w-full py-3.5 bg-white hover:bg-brand-50 text-brand-700 font-extrabold rounded-full text-xs text-center transition shadow-soft flex items-center justify-center gap-2 block">
                    <i class="fa-solid fa-bolt text-brand-500"></i>
                    <span>Mulai Rancang Sekarang</span>
                </a>
            </div>

            <!-- Other Destinations in the same Region -->
            <?php if (!empty($otherDests)): ?>
            <div class="bg-surface rounded-card p-5 border border-line shadow-soft space-y-4">
                <h3 class="font-display font-bold text-sm text-ink flex items-center gap-2">
                    <i class="fa-solid fa-compass text-brand-500"></i>
                    <span>Destinasi Lain di <?= esc($destination['region']) ?></span>
                </h3>

                <div class="space-y-3">
                    <?php foreach ($otherDests as $od): ?>
                        <a href="<?= site_url('/explore/' . $od['slug']) ?>"
                           class="flex items-center gap-3 p-2 rounded-xl hover:bg-canvas transition border border-transparent hover:border-line group">
                            <img src="<?= base_url(esc($od['photo'])) ?>"
                                 alt="<?= esc($od['name']) ?>"
                                 class="w-12 h-12 rounded-lg object-cover shrink-0">
                            <div class="flex-1 min-w-0">
                                <h4 class="font-bold text-xs text-ink group-hover:text-brand-600 transition truncate">
                                    <?= esc($od['name']) ?>
                                </h4>
                                <div class="flex items-center gap-1.5 text-[10px] text-ink-faint mt-0.5">
                                    <span class="text-yellow-500 font-bold">★ <?= number_format((float) $od['avg_rating'], 1) ?></span>
                                    <span>&bull;</span>
                                    <span class="truncate"><?= esc($od['category']) ?></span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>

</div>
<?= $this->endSection() ?>
