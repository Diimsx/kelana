<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="space-y-10">

    <!-- Hero Banner -->
    <div class="relative rounded-card overflow-hidden bg-gradient-to-r from-brand-900 via-brand-800 to-brand-700 text-white p-8 sm:p-12 shadow-soft">
        <div class="absolute -right-10 -bottom-10 opacity-10 pointer-events-none select-none">
            <i class="fa-solid fa-earth-asia text-[280px]"></i>
        </div>

        <div class="relative z-10 max-w-3xl space-y-4">
            <div class="inline-flex items-center gap-2 px-3 py-1 bg-[#1a0f09]/60 rounded-full text-xs font-bold tracking-wide uppercase text-brand-200 border border-white/20">
                <i class="fa-solid fa-compass" aria-hidden="true"></i>
                <span>Jelajah Nusantara</span>
            </div>

            <h1 class="font-display font-black text-3xl sm:text-5xl tracking-tight leading-tight">
                Temukan Destinasi <span class="text-brand-300">Impian</span> Berikutnya
            </h1>

            <p class="text-white/80 text-sm sm:text-base leading-relaxed max-w-2xl">
                Jelajahi panduan lengkap wisata seantero Indonesia, ulasan jujur dari komunitas traveler, estimasi budget harian, dan langsung buat itinerary cerdas dengan AI dalam 1 klik.
            </p>

            <!-- Quick Stats Counters -->
            <div class="pt-4 flex flex-wrap items-center gap-6 text-xs text-white/90">
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center font-bold text-brand-200">
                        <i class="fa-solid fa-location-dot"></i>
                    </span>
                    <div>
                        <p class="font-extrabold text-sm text-white"><?= number_format($totalDests) ?>+</p>
                        <p class="text-[11px] text-white/70">Destinasi Pilihan</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center font-bold text-brand-200">
                        <i class="fa-solid fa-star"></i>
                    </span>
                    <div>
                        <p class="font-extrabold text-sm text-white"><?= number_format($totalReviews) ?>+</p>
                        <p class="text-[11px] text-white/70">Ulasan Terverifikasi</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center font-bold text-brand-200">
                        <i class="fa-solid fa-route"></i>
                    </span>
                    <div>
                        <p class="font-extrabold text-sm text-white">6 Wilayah</p>
                        <p class="text-[11px] text-white/70">Seluruh Indonesia</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search & Filters -->
    <div class="bg-surface rounded-card p-6 border border-line shadow-soft space-y-6">
        <form method="GET" action="<?= site_url('/explore') ?>" class="space-y-5">
            <!-- Search & Sort Row -->
            <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
                <div class="md:col-span-8 relative">
                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-ink-faint">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>
                    <input type="text" name="q" value="<?= esc($search) ?>"
                           placeholder="Cari kota, pulau, candi, pantai, atau objek wisata (misal: Komodo, Bromo, Prambanan)..."
                           class="w-full pl-11 pr-4 py-3 bg-canvas border border-line rounded-field text-ink placeholder:text-ink-faint text-sm focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition">
                </div>

                <div class="md:col-span-4 flex items-center gap-2">
                    <div class="relative w-full">
                        <select name="sort" onchange="this.form.submit()" aria-label="Urutkan destinasi"
                                class="w-full min-h-[44px] px-4 py-3 bg-canvas border border-line rounded-field text-ink text-sm appearance-none focus:border-brand-600 transition font-medium">
                            <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Paling Populer</option>
                            <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Rating Tertinggi</option>
                            <option value="reviews" <?= $sort === 'reviews' ? 'selected' : '' ?>>Ulasan Terbanyak</option>
                            <option value="cheapest" <?= $sort === 'cheapest' ? 'selected' : '' ?>>Paling Hemat</option>
                            <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Nama (A - Z)</option>
                        </select>
                        <i class="fa-solid fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-xs text-ink-faint pointer-events-none" aria-hidden="true"></i>
                    </div>

                    <button type="submit" class="min-h-[44px] px-5 py-3 bg-brand-600 hover:bg-brand-700 text-white font-bold rounded-field text-sm transition shadow-soft flex items-center gap-2 shrink-0">
                        <i class="fa-solid fa-filter" aria-hidden="true"></i>
                        <span class="hidden sm:inline">Terapkan</span>
                    </button>
                </div>
            </div>

            <!-- Region Filter Tabs -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-ink-soft uppercase tracking-wider">Wilayah Indonesia:</span>
                    <?php if ($region !== 'Semua' || $category !== 'Semua' || ($placeType ?? 'Semua') !== 'Semua' || !empty($search)): ?>
                        <a href="<?= site_url('/explore') ?>" class="text-xs font-semibold text-brand-600 hover:text-brand-700 transition">
                            <i class="fa-solid fa-xmark mr-1"></i> Reset Filter
                        </a>
                    <?php endif; ?>
                </div>

                <div class="flex flex-wrap gap-2">
                    <?php foreach ($regions as $r): ?>
                        <label class="cursor-pointer">
                            <input type="radio" name="region" value="<?= esc($r) ?>"
                                   <?= $region === $r ? 'checked' : '' ?>
                                   onchange="this.form.submit()" class="sr-only">
                            <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-bold transition <?= $region === $r ? 'bg-brand-500 text-white shadow-soft ring-2 ring-brand-300' : 'bg-canvas text-ink-soft hover:bg-brand-50 hover:text-brand-600 border border-line' ?>">
                                <?= esc($r) ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Tipe Tempat Filter Tabs (Request 2: Wisata, Kota, Hotel, Kuliner) -->
            <div class="space-y-2 pt-2 border-t border-line/60">
                <span class="text-xs font-bold text-ink-soft uppercase tracking-wider block">Tipe Tempat & Destinasi:</span>
                <div class="flex flex-wrap gap-2">
                    <?php 
                        $typesList = [
                            'Semua'   => ['label' => 'Semua Tipe', 'icon' => 'fa-shapes'],
                            'wisata'  => ['label' => 'Tempat Wisata', 'icon' => 'fa-mountain-sun'],
                            'hotel'   => ['label' => 'Hotel & Penginapan', 'icon' => 'fa-hotel'],
                            'kuliner' => ['label' => 'Kuliner Khas', 'icon' => 'fa-utensils'],
                            'kota'    => ['label' => 'Kota / Destinasi', 'icon' => 'fa-city'],
                        ];
                    ?>
                    <?php foreach ($typesList as $tKey => $tData): ?>
                        <label class="cursor-pointer">
                            <input type="radio" name="type" value="<?= esc($tKey) ?>"
                                   <?= ($placeType ?? 'Semua') === $tKey ? 'checked' : '' ?>
                                   onchange="this.form.submit()" class="sr-only">
                            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold transition <?= ($placeType ?? 'Semua') === $tKey ? 'bg-ink text-white shadow-sm ring-2 ring-ink/30' : 'bg-canvas text-ink-soft hover:bg-brand-50 hover:text-brand-600 border border-line' ?>">
                                <i class="fa-solid <?= $tData['icon'] ?> text-[10px]"></i>
                                <?= esc($tData['label']) ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Category Filter Pills -->
            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-line/60">
                <span class="text-xs font-bold text-ink-soft uppercase tracking-wider mr-2">Suasana:</span>
                <?php foreach ($categories as $cat): ?>
                    <label class="cursor-pointer">
                        <input type="radio" name="category" value="<?= esc($cat) ?>"
                               <?= $category === $cat ? 'checked' : '' ?>
                               onchange="this.form.submit()" class="sr-only">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold transition <?= $category === $cat ? 'bg-brand-600 text-white shadow-sm' : 'bg-surface text-ink-faint hover:text-ink hover:bg-canvas border border-line' ?>">
                            <?php if ($cat === 'Bahari'): ?><i class="fa-solid fa-water text-[10px]"></i><?php endif; ?>
                            <?php if ($cat === 'Budaya'): ?><i class="fa-solid fa-landmark text-[10px]"></i><?php endif; ?>
                            <?php if ($cat === 'Pegunungan'): ?><i class="fa-solid fa-mountain text-[10px]"></i><?php endif; ?>
                            <?php if ($cat === 'Alam'): ?><i class="fa-solid fa-tree text-[10px]"></i><?php endif; ?>
                            <?php if ($cat === 'Kuliner'): ?><i class="fa-solid fa-utensils text-[10px]"></i><?php endif; ?>
                            <?= esc($cat) ?>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </form>
    </div>

    <!-- Live Google Places Search Results (Request 4: Data Asli Google Places API) -->
    <?php if (!empty($liveGooglePlaces)): ?>
        <div class="bg-surface rounded-card p-6 border border-line shadow-soft space-y-4">
            <div class="flex items-center justify-between flex-wrap gap-2 border-b border-line pb-3">
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-sm border border-emerald-200">
                        <i class="fa-brands fa-google text-xs"></i>
                    </span>
                    <div>
                        <h3 class="font-display font-bold text-base text-ink flex items-center gap-2">
                            <span>Tempat Terverifikasi Google Places API</span>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold uppercase">Live Google API</span>
                        </h3>
                        <p class="text-xs text-ink-soft">Data live langsung dari Google Maps: rating, jumlah ulasan, jam buka, dan titik lokasi akurat.</p>
                    </div>
                </div>
                <span class="text-xs text-ink-faint font-semibold"><?= count($liveGooglePlaces) ?> tempat ditemukan</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach ($liveGooglePlaces as $gp): ?>
                    <?php
                        $gpType = $gp['place_type'] ?? 'wisata';
                        $gpBadge = match($gpType) {
                            'hotel'   => ['label' => 'Hotel & Penginapan', 'class' => 'bg-indigo-100 text-indigo-800 border-indigo-200', 'icon' => 'fa-hotel'],
                            'kuliner' => ['label' => 'Kuliner Khas', 'class' => 'bg-amber-100 text-amber-900 border-amber-200', 'icon' => 'fa-utensils'],
                            'kota'    => ['label' => 'Kota / Destinasi', 'class' => 'bg-sky-100 text-sky-800 border-sky-200', 'icon' => 'fa-city'],
                            default   => ['label' => 'Tempat Wisata', 'class' => 'bg-emerald-100 text-emerald-800 border-emerald-200', 'icon' => 'fa-mountain-sun'],
                        };
                    ?>
                    <div class="p-4 rounded-2xl bg-canvas border border-line/80 hover:border-brand-300 hover:shadow-soft transition flex flex-col justify-between space-y-3">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border <?= $gpBadge['class'] ?>">
                                    <i class="fa-solid <?= $gpBadge['icon'] ?> text-[9px]"></i>
                                    <span><?= esc($gpBadge['label']) ?></span>
                                </span>
                                <?php if ($gp['is_open'] !== null): ?>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold <?= $gp['is_open'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' ?>">
                                        <span class="w-1.5 h-1.5 rounded-full <?= $gp['is_open'] ? 'bg-emerald-500' : 'bg-rose-500' ?>"></span>
                                        <?= $gp['is_open'] ? 'Buka' : 'Tutup' ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <h4 class="font-display font-extrabold text-sm text-ink line-clamp-1" title="<?= esc($gp['name']) ?>">
                                <?= esc($gp['name']) ?>
                            </h4>

                            <?php if (!empty($gp['rating'])): ?>
                                <div class="flex items-center gap-1.5 text-xs">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 text-amber-900 font-extrabold text-[11px] border border-amber-200">
                                        <i class="fa-solid fa-star text-amber-500 text-[10px]"></i>
                                        <?= number_format((float) $gp['rating'], 1) ?>
                                    </span>
                                    <?php if (!empty($gp['user_rating_count'])): ?>
                                        <span class="text-ink-soft text-[10px] font-medium">(<?= number_format((int) $gp['user_rating_count']) ?> ulasan)</span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <p class="text-xs text-ink-soft line-clamp-2 leading-relaxed">
                                <i class="fa-solid fa-location-dot text-brand-500 text-[10px] mr-1"></i>
                                <?= esc($gp['address'] ?: 'Lokasi terdaftar di Google Maps') ?>
                            </p>
                        </div>

                        <div class="pt-2 border-t border-line/60 flex items-center justify-between gap-2">
                            <a href="<?= esc($gp['google_maps_url']) ?>" target="_blank" rel="noopener noreferrer"
                               class="text-[11px] font-bold text-brand-600 hover:text-brand-700 inline-flex items-center gap-1">
                                <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                                <span>Google Maps</span>
                            </a>

                            <a href="<?= site_url('/trips/new?destination=' . urlencode($gp['name'])) ?>"
                               class="px-3 py-1.5 rounded-full bg-brand-500 hover:bg-brand-600 text-white text-[11px] font-bold transition shadow-2xs inline-flex items-center gap-1">
                                <i class="fa-solid fa-plus text-[10px]"></i>
                                <span>Rancang Trip</span>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Destinations Grid -->
    <?php if (empty($destinations)): ?>
        <div class="bg-surface rounded-card p-12 text-center border border-line shadow-soft max-w-lg mx-auto space-y-4">
            <div class="w-16 h-16 rounded-full bg-brand-50 text-brand-500 flex items-center justify-center text-2xl mx-auto shadow-inner">
                <i class="fa-solid fa-compass"></i>
            </div>
            <h3 class="font-display font-bold text-xl text-ink">Tidak ada destinasi yang cocok</h3>
            <p class="text-sm text-ink-soft">
                Coba ubah kata kunci pencarian atau pilih filter wilayah "Semua" untuk menemukan destinasi lainnya.
            </p>
            <a href="<?= site_url('/explore') ?>" class="inline-flex items-center gap-2 px-5 py-2.5 bg-brand-500 hover:bg-brand-600 text-white font-bold rounded-full text-xs transition shadow-soft">
                <i class="fa-solid fa-arrow-rotate-left"></i>
                Lihat Semua Destinasi
            </a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($destinations as $dest): ?>
                <?php
                    // Request 2: Ubah seluruh card tempat sesuai tipenya (Wisata, Kota, Hotel, Kuliner)
                    $placeType = $dest['place_type'] ?? 'wisata';
                    $typeBadge = match($placeType) {
                        'hotel'   => ['label' => 'Hotel & Penginapan', 'color' => 'bg-indigo-600', 'border' => 'border-l-indigo-500', 'icon' => 'fa-hotel'],
                        'kuliner' => ['label' => 'Kuliner Khas', 'color' => 'bg-amber-600', 'border' => 'border-l-amber-500', 'icon' => 'fa-utensils'],
                        'kota'    => ['label' => 'Destinasi Kota', 'color' => 'bg-sky-600', 'border' => 'border-l-sky-500', 'icon' => 'fa-city'],
                        default   => ['label' => 'Tempat Wisata', 'color' => 'bg-emerald-600', 'border' => 'border-l-emerald-500', 'icon' => 'fa-mountain-sun'],
                    };

                    $gPlace = $dest['google_place'] ?? null;
                    $displayRating = !empty($gPlace['rating']) ? (float) $gPlace['rating'] : (float) $dest['avg_rating'];
                    $displayReviews = !empty($gPlace['user_rating_count']) ? (int) $gPlace['user_rating_count'] : (int) $dest['review_count'];
                    $mapsUrl = !empty($gPlace['google_maps_url']) ? $gPlace['google_maps_url'] : ('https://www.google.com/maps/search/?api=1&query=' . urlencode($dest['name']));
                ?>
                <div class="group bg-surface rounded-card border border-line overflow-hidden shadow-soft hover:shadow-lift transition-all duration-300 flex flex-col border-l-4 <?= $typeBadge['border'] ?>">
                    <!-- Photo Header -->
                    <div class="relative h-56 overflow-hidden bg-brand-100">
                        <img src="<?= base_url(esc($dest['photo'])) ?>"
                             alt="<?= esc($dest['name']) ?>"
                             loading="lazy"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">

                        <div class="absolute inset-0 bg-gradient-to-t from-ink/90 via-ink/30 to-transparent"></div>

                        <!-- Place Type & Bookmark Badges -->
                        <div class="absolute top-3 inset-x-3 flex justify-between items-center text-xs">
                            <!-- Type Badge (Wisata, Kota, Hotel, Kuliner) -->
                            <span class="px-2.5 py-1 <?= $typeBadge['color'] ?>/95 backdrop-blur-md text-white rounded-full font-bold text-[10px] tracking-wide uppercase shadow-sm flex items-center gap-1">
                                <i class="fa-solid <?= $typeBadge['icon'] ?> text-[9px]"></i>
                                <span><?= esc($typeBadge['label']) ?></span>
                            </span>

                            <div class="flex items-center gap-1.5">
                                <?php if (auth()->loggedIn()): ?>
                                    <form action="<?= site_url('/bookmarks/toggle') ?>" method="POST" class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="place_name" value="<?= esc($dest['name']) ?>">
                                        <input type="hidden" name="place_location" value="<?= esc($dest['region']) ?>">
                                        <input type="hidden" name="destination_slug" value="<?= esc($dest['slug']) ?>">
                                        <input type="hidden" name="category" value="<?= esc($placeType === 'hotel' ? 'Penginapan' : ($placeType === 'kuliner' ? 'Kuliner' : 'Wisata')) ?>">
                                        <button type="submit" class="w-7 h-7 rounded-full bg-white/90 hover:bg-white text-ink-faint hover:text-amber-500 flex items-center justify-center transition shadow-sm cursor-pointer" title="Simpan destinasi">
                                            <i class="fa-regular fa-bookmark text-[11px]"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <span class="px-2.5 py-1 bg-white/90 backdrop-blur-md text-ink rounded-full font-bold text-[10px] shadow-sm">
                                    <?= esc($dest['region']) ?>
                                </span>
                            </div>
                        </div>

                        <!-- Bottom Over-Image Info: Google Places Verified Rating -->
                        <div class="absolute bottom-3 inset-x-3 text-white space-y-1">
                            <div class="flex items-center gap-1.5 flex-wrap text-xs">
                                <span class="flex items-center gap-1 text-amber-300 font-extrabold bg-black/50 backdrop-blur-sm px-2 py-0.5 rounded-md border border-amber-300/30">
                                    <i class="fa-solid fa-star text-amber-400 text-xs"></i>
                                    <?= number_format($displayRating, 1) ?>
                                </span>
                                <span class="text-white/85 text-[11px]">(<?= number_format($displayReviews) ?> ulasan)</span>

                                <!-- Google Maps Verified Pill (Request 4) -->
                                <?php if (!empty($gPlace['is_verified'])): ?>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-950/70 text-emerald-300 text-[10px] font-bold border border-emerald-400/40 backdrop-blur-sm">
                                        <i class="fa-brands fa-google text-[9px]"></i>
                                        <span>Google Verified</span>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <h3 class="font-display font-extrabold text-xl text-white group-hover:text-brand-200 transition line-clamp-1">
                                <?= esc($dest['name']) ?>
                            </h3>
                        </div>
                    </div>

                    <!-- Card Body -->
                    <div class="p-5 flex-1 flex flex-col justify-between space-y-4">
                        <div class="space-y-2.5">
                            <!-- Iconic landmark / Spot -->
                            <div class="flex items-center justify-between text-xs font-semibold">
                                <span class="text-brand-600 line-clamp-1 flex items-center gap-1.5">
                                    <i class="fa-solid fa-landmark-dome text-[11px]"></i>
                                    <?= esc($dest['object'] ?? $dest['name']) ?>
                                </span>
                                
                                <!-- Direct Google Maps Link -->
                                <a href="<?= esc($mapsUrl) ?>" target="_blank" rel="noopener noreferrer"
                                   class="text-[11px] text-ink-faint hover:text-brand-600 transition flex items-center gap-1 shrink-0 font-bold"
                                   title="Lihat titik di Google Maps">
                                    <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                                    <span>Maps</span>
                                </a>
                            </div>

                            <!-- Tagline -->
                            <p class="text-xs text-ink-soft line-clamp-2 leading-relaxed">
                                <?= esc($dest['tagline'] ?? $dest['description']) ?>
                            </p>

                            <!-- Address from Google Places if available -->
                            <?php if (!empty($gPlace['address'])): ?>
                                <p class="text-[11px] text-ink-soft line-clamp-1 flex items-center gap-1 pt-0.5">
                                    <i class="fa-solid fa-location-dot text-brand-500 text-[10px] shrink-0"></i>
                                    <span class="truncate"><?= esc($gPlace['address']) ?></span>
                                </p>
                            <?php endif; ?>
                        </div>

                        <!-- Card Footer Details -->
                        <div class="pt-3 border-t border-line/80 space-y-3">
                            <div class="flex items-center justify-between text-xs">
                                <?php $destMinDaily = \Config\Destinations::getMinBudgetPerDay((string) $dest['name']) ?: (int) ($dest['avg_cost_per_day'] ?? 250000); ?>
                                <div class="text-ink-soft">
                                    <span class="text-[10px] text-ink-faint block">Minimal Budget</span>
                                    <span class="font-bold text-ink tabular-nums">Rp <?= number_format($destMinDaily, 0, ',', '.') ?></span>
                                    <span class="text-[10px] text-ink-faint">/org/hari</span>
                                </div>

                                <div class="text-right">
                                    <span class="text-[10px] text-ink-faint block">Musim Terbaik</span>
                                    <span class="font-semibold text-brand-700 text-[11px]">
                                        <i class="fa-regular fa-sun text-[10px] mr-0.5 text-brand-500"></i>
                                        <?= esc($dest['best_season'] ?? 'Mei - Okt') ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="grid grid-cols-2 gap-2 pt-1">
                                <a href="<?= site_url('/explore/' . $dest['slug']) ?>"
                                   class="px-3 py-2 bg-canvas hover:bg-brand-50 border border-line hover:border-brand-200 text-ink-soft hover:text-brand-600 rounded-field text-xs font-bold text-center transition flex items-center justify-center gap-1.5">
                                    <i class="fa-regular fa-file-lines text-xs"></i>
                                    <span>Panduan</span>
                                </a>

                                <a href="<?= site_url('/trips/new?destination=' . urlencode($dest['name'])) ?>"
                                   class="px-3 py-2 bg-brand-500 hover:bg-brand-600 text-white rounded-field text-xs font-bold text-center transition shadow-soft flex items-center justify-center gap-1.5">
                                    <i class="fa-solid fa-wand-magic-sparkles text-xs"></i>
                                    <span>Rancang AI</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <div class="pt-6 flex justify-center">
            <?= $pager->links('default', 'default_full') ?>
        </div>
    <?php endif; ?>

</div>
<?= $this->endSection() ?>
