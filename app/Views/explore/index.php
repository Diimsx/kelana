<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="space-y-10">

    <!-- ═══════════════════════════════════════════════════ HERO BANNER ═══ -->
    <div class="relative rounded-card overflow-hidden bg-gradient-to-r from-brand-900 via-brand-800 to-brand-700 text-white p-8 sm:p-12 shadow-soft">
        <div class="absolute -right-10 -bottom-10 opacity-10 pointer-events-none select-none">
            <i class="fa-solid fa-earth-asia text-[280px]"></i>
        </div>

        <div class="relative z-10 max-w-3xl space-y-4">
            <div class="inline-flex items-center gap-2 px-3 py-1 bg-white/15 backdrop-blur-md rounded-full text-xs font-bold tracking-wide uppercase text-brand-200 border border-white/20">
                <i class="fa-solid fa-compass"></i>
                <span>Explore Nusantara &middot; TripAdvisor & Wanderlog Style</span>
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

    <!-- ═══════════════════════════════════════════════════ SEARCH & FILTERS ═══ -->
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
                        <select name="sort" onchange="this.form.submit()"
                                class="w-full px-4 py-3 bg-canvas border border-line rounded-field text-ink text-sm appearance-none focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 cursor-pointer transition font-medium">
                            <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>🔥 Paling Populer</option>
                            <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>⭐ Rating Tertinggi</option>
                            <option value="reviews" <?= $sort === 'reviews' ? 'selected' : '' ?>>💬 Ulasan Terbanyak</option>
                            <option value="cheapest" <?= $sort === 'cheapest' ? 'selected' : '' ?>>💰 Paling Hemat</option>
                            <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>🔤 Nama (A - Z)</option>
                        </select>
                        <i class="fa-solid fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-xs text-ink-faint pointer-events-none"></i>
                    </div>

                    <button type="submit" class="px-5 py-3 bg-brand-500 hover:bg-brand-600 text-white font-bold rounded-field text-sm transition shadow-soft flex items-center gap-2 shrink-0">
                        <i class="fa-solid fa-filter"></i>
                        <span class="hidden sm:inline">Terapkan</span>
                    </button>
                </div>
            </div>

            <!-- Region Filter Tabs -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-ink-soft uppercase tracking-wider">Wilayah Indonesia:</span>
                    <?php if ($region !== 'Semua' || $category !== 'Semua' || !empty($search)): ?>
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

            <!-- Category Filter Pills -->
            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-line/60">
                <span class="text-xs font-bold text-ink-soft uppercase tracking-wider mr-2">Kategori:</span>
                <?php foreach ($categories as $cat): ?>
                    <label class="cursor-pointer">
                        <input type="radio" name="category" value="<?= esc($cat) ?>"
                               <?= $category === $cat ? 'checked' : '' ?>
                               onchange="this.form.submit()" class="sr-only">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold transition <?= $category === $cat ? 'bg-ink text-white shadow-sm' : 'bg-surface text-ink-faint hover:text-ink hover:bg-canvas border border-line' ?>">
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

    <!-- ═══════════════════════════════════════════════════ DESTINATIONS GRID ═══ -->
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
                <div class="group bg-surface rounded-card border border-line overflow-hidden shadow-soft hover:shadow-lift transition-all duration-300 flex flex-col">
                    <!-- Photo Header -->
                    <div class="relative h-56 overflow-hidden bg-brand-100">
                        <img src="<?= base_url(esc($dest['photo'])) ?>"
                             alt="<?= esc($dest['name']) ?>"
                             loading="lazy"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">

                        <div class="absolute inset-0 bg-gradient-to-t from-ink/80 via-ink/20 to-transparent"></div>

                        <!-- Region & Category Badges -->
                        <div class="absolute top-3 inset-x-3 flex justify-between items-center text-xs">
                            <span class="px-3 py-1 bg-white/90 backdrop-blur-md rounded-full font-bold text-ink text-[11px] shadow-sm">
                                <?= esc($dest['region']) ?>
                            </span>

                            <div class="flex items-center gap-1.5">
                                <?php if (auth()->loggedIn()): ?>
                                    <form action="<?= site_url('/bookmarks/toggle') ?>" method="POST" class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="place_name" value="<?= esc($dest['name']) ?>">
                                        <input type="hidden" name="place_location" value="<?= esc($dest['region']) ?>">
                                        <input type="hidden" name="destination_slug" value="<?= esc($dest['slug']) ?>">
                                        <input type="hidden" name="category" value="<?= esc($dest['category'] ?? 'Wisata') ?>">
                                        <button type="submit" class="w-7 h-7 rounded-full bg-white/90 hover:bg-white text-ink-faint hover:text-amber-500 flex items-center justify-center transition shadow-sm cursor-pointer" title="Simpan destinasi">
                                            <i class="fa-regular fa-bookmark text-[11px]"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <span class="px-2.5 py-1 bg-brand-500/90 backdrop-blur-md text-white rounded-full font-bold text-[10px] tracking-wide uppercase shadow-sm">
                                    <?= esc($dest['category']) ?>
                                </span>
                            </div>
                        </div>

                        <!-- Bottom Over-Image Info -->
                        <div class="absolute bottom-3 inset-x-3 text-white space-y-1">
                            <div class="flex items-center gap-1 text-xs">
                                <span class="flex items-center gap-1 text-yellow-300 font-extrabold">
                                    <i class="fa-solid fa-star text-xs"></i>
                                    <?= number_format((float) $dest['avg_rating'], 2) ?>
                                </span>
                                <span class="text-white/80 text-[11px]">(<?= (int) $dest['review_count'] ?> ulasan)</span>
                            </div>

                            <h3 class="font-display font-extrabold text-xl text-white group-hover:text-brand-200 transition line-clamp-1">
                                <?= esc($dest['name']) ?>
                            </h3>
                        </div>
                    </div>

                    <!-- Card Body -->
                    <div class="p-5 flex-1 flex flex-col justify-between space-y-4">
                        <div class="space-y-2.5">
                            <!-- Iconic landmark -->
                            <div class="flex items-center gap-1.5 text-xs font-semibold text-brand-600">
                                <i class="fa-solid fa-landmark-dome text-[11px]"></i>
                                <span class="line-clamp-1"><?= esc($dest['object'] ?? $dest['name']) ?></span>
                            </div>

                            <!-- Tagline -->
                            <p class="text-xs text-ink-soft line-clamp-2 leading-relaxed">
                                <?= esc($dest['tagline'] ?? $dest['description']) ?>
                            </p>
                        </div>

                        <!-- Card Footer Details -->
                        <div class="pt-3 border-t border-line/80 space-y-3">
                            <div class="flex items-center justify-between text-xs">
                                <div class="text-ink-soft">
                                    <span class="text-[10px] text-ink-faint block">Estimasi Harian</span>
                                    <span class="font-bold text-ink">Rp <?= number_format($dest['avg_cost_per_day'], 0, ',', '.') ?></span>
                                    <span class="text-[10px] text-ink-faint">/hari</span>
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
