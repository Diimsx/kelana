<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8" x-data="{
    activeTab: 'itinerary',
    copied: false,
    copyLink() {
        navigator.clipboard.writeText(window.location.href);
        this.copied = true;
        setTimeout(() => { this.copied = false; }, 3000);
    }
}">
    <!-- Public Banner Header -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-stone-950 via-brand-950 to-ink text-white p-6 sm:p-10 shadow-lift mb-8">
        <?php $heroPhoto = \Config\Destinations::getPhoto($trip['destination']); ?>
        <?php if (!empty($heroPhoto)): ?>
            <img src="<?= esc($heroPhoto) ?>" alt="" class="absolute inset-0 w-full h-full object-cover opacity-25 mix-blend-luminosity scale-105 pointer-events-none">
        <?php endif; ?>
        <div class="absolute inset-0 bg-gradient-to-r from-stone-950 via-stone-950/80 to-stone-950/40 pointer-events-none"></div>

        <!-- Ambient Glow -->
        <div class="absolute -right-16 -top-16 w-80 h-80 rounded-full bg-brand-500/20 blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
            <div class="max-w-2xl">
                <!-- Creator & Badges -->
                <div class="flex flex-wrap items-center gap-2 mb-3">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-xs font-bold text-brand-100">
                        <i class="fa-solid fa-earth-asia text-brand-400"></i>
                        <span>Rencana Perjalanan Publik</span>
                    </span>

                    <?php if (($trip['fork_count'] ?? 0) > 0): ?>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-400/20 border border-amber-400/30 text-xs font-bold text-amber-200">
                            <i class="fa-solid fa-code-fork"></i>
                            <span><?= esc($trip['fork_count']) ?>x disalin traveler</span>
                        </span>
                    <?php endif; ?>

                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 text-xs font-medium text-white/80">
                        <i class="fa-regular fa-calendar"></i>
                        <span><?= date('d M Y', strtotime($trip['start_date'])) ?> - <?= date('d M Y', strtotime($trip['end_date'])) ?></span>
                    </span>
                </div>

                <!-- Destination Title -->
                <h1 class="font-display font-extrabold text-3xl sm:text-5xl text-white tracking-tight leading-tight">
                    <?= esc($trip['destination']) ?>
                </h1>

                <!-- Creator Attribution & Bio -->
                <div class="flex items-center gap-3 mt-4">
                    <a href="<?= site_url('/u/' . ($creator['username'] ?? 'traveler')) ?>" class="flex items-center gap-2.5 group">
                        <div class="w-10 h-10 rounded-full bg-brand-600 border-2 border-white/40 flex items-center justify-center font-bold text-sm text-white overflow-hidden shadow-soft">
                            <?php if (!empty($creator['avatar'])): ?>
                                <img src="<?= esc($creator['avatar']) ?>" alt="Avatar" class="w-full h-full object-cover">
                            <?php else: ?>
                                <?= esc(strtoupper(substr($creator['username'] ?? 'TR', 0, 2))) ?>
                            <?php endif; ?>
                        </div>
                        <div>
                            <p class="text-xs text-white/70 font-medium">Dirancang oleh</p>
                            <p class="text-sm font-bold text-white group-hover:text-brand-300 transition flex items-center gap-1">
                                <span><?= esc($creator['display_name'] ?? $creator['username'] ?? 'Traveler') ?></span>
                                <span class="text-white/60 font-normal text-xs">(@<?= esc($creator['username'] ?? 'traveler') ?>)</span>
                            </p>
                        </div>
                    </a>
                </div>

                <!-- Quick Stats Pills -->
                <div class="flex flex-wrap items-center gap-4 mt-6 pt-5 border-t border-white/10 text-xs text-white/90">
                    <div class="flex items-center gap-1.5">
                        <i class="fa-solid fa-users text-brand-300"></i>
                        <span><?= esc($trip['people_count']) ?> Orang</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <i class="fa-solid fa-wallet text-brand-300"></i>
                        <span>Budget Total: <strong>Rp <?= number_format($trip['budget'], 0, ',', '.') ?></strong></span>
                    </div>
                    <?php if ((int)$trip['people_count'] > 1): ?>
                        <div class="flex items-center gap-1.5 text-brand-200">
                            <i class="fa-solid fa-user-tag text-xs"></i>
                            <span>Rp <?= number_format(round($trip['budget'] / $trip['people_count']), 0, ',', '.') ?> / pax</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Action Buttons: Fork & Share -->
            <div class="flex flex-col sm:flex-row lg:flex-col gap-3 shrink-0">
                <?php if (auth()->loggedIn()): ?>
                    <form action="<?= site_url('/trips/' . $trip['id'] . '/fork') ?>" method="POST">
                        <?= csrf_field() ?>
                        <button type="submit" class="w-full px-6 py-3.5 rounded-full bg-brand-500 hover:bg-brand-600 text-white font-extrabold text-xs shadow-lift hover:scale-102 transition flex items-center justify-center gap-2">
                            <i class="fa-solid fa-code-fork text-base"></i>
                            <span>Salin Trip Ini ke Akunmu (Fork)</span>
                        </button>
                    </form>
                <?php else: ?>
                    <a href="<?= site_url('/login?redirect=' . urlencode(current_url())) ?>" class="w-full px-6 py-3.5 rounded-full bg-brand-500 hover:bg-brand-600 text-white font-extrabold text-xs shadow-lift hover:scale-102 transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-code-fork text-base"></i>
                        <span>Masuk untuk Salin Trip Ini</span>
                    </a>
                <?php endif; ?>

                <button @click="copyLink()" type="button" class="px-5 py-3 rounded-full bg-white/15 hover:bg-white/25 backdrop-blur-md text-white font-bold text-xs border border-white/20 transition flex items-center justify-center gap-2">
                    <i class="fa-solid" :class="copied ? 'fa-check text-emerald-400' : 'fa-share-nodes'"></i>
                    <span x-text="copied ? 'Tautan Disalin!' : 'Bagikan Rencana Liburan'"></span>
                </button>

                <?php if ($isOwner): ?>
                    <a href="<?= site_url('/trips/' . $trip['id']) ?>" class="px-5 py-2.5 rounded-full bg-white/10 hover:bg-white/20 text-white/90 text-xs font-semibold text-center transition">
                        <i class="fa-solid fa-pen-to-square mr-1"></i> Buka Mode Editor Pemilik
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Tab Navigation -->
    <div class="flex items-center gap-2 border-b border-line pb-4 mb-6 overflow-x-auto no-scrollbar">
        <button @click="activeTab = 'itinerary'"
                :class="activeTab === 'itinerary' ? 'bg-brand-500 text-white shadow-soft' : 'bg-surface text-ink-soft hover:bg-canvas hover:text-ink border border-line'"
                class="px-5 py-2 rounded-full text-xs font-bold transition flex items-center gap-2 shrink-0">
            <i class="fa-regular fa-calendar-days"></i>
            <span>Jadwal Harian (<?= count($itinerary) ?> Agenda)</span>
        </button>

        <button @click="activeTab = 'weather'"
                :class="activeTab === 'weather' ? 'bg-brand-500 text-white shadow-soft' : 'bg-surface text-ink-soft hover:bg-canvas hover:text-ink border border-line'"
                class="px-5 py-2 rounded-full text-xs font-bold transition flex items-center gap-2 shrink-0">
            <i class="fa-solid fa-cloud-sun"></i>
            <span>Prakiraan Cuaca BMKG</span>
        </button>

        <button @click="activeTab = 'packing'"
                :class="activeTab === 'packing' ? 'bg-brand-500 text-white shadow-soft' : 'bg-surface text-ink-soft hover:bg-canvas hover:text-ink border border-line'"
                class="px-5 py-2 rounded-full text-xs font-bold transition flex items-center gap-2 shrink-0">
            <i class="fa-solid fa-suitcase"></i>
            <span>Smart Packing List (<?= count($packing) ?> Item)</span>
        </button>

        <button @click="activeTab = 'worstcases'"
                :class="activeTab === 'worstcases' ? 'bg-brand-500 text-white shadow-soft' : 'bg-surface text-ink-soft hover:bg-canvas hover:text-ink border border-line'"
                class="px-5 py-2 rounded-full text-xs font-bold transition flex items-center gap-2 shrink-0">
            <i class="fa-solid fa-shield-heart"></i>
            <span>Rencana Cadangan & Darurat</span>
        </button>

        <button @click="activeTab = 'hotel'"
                :class="activeTab === 'hotel' ? 'bg-brand-500 text-white shadow-soft' : 'bg-surface text-ink-soft hover:bg-canvas hover:text-ink border border-line'"
                class="px-5 py-2 rounded-full text-xs font-bold transition flex items-center gap-2 shrink-0">
            <i class="fa-solid fa-hotel"></i>
            <span>Hotel & Penginapan</span>
        </button>
    </div>

    <!-- TAB 1: ITINERARY HARIAN -->
    <div x-show="activeTab === 'itinerary'" x-transition class="space-y-8">
        <?php if (empty($itineraryByDay)): ?>
            <div class="text-center py-12 bg-surface rounded-3xl border border-line p-6">
                <p class="text-ink-soft text-xs">Belum ada agenda terdaftar dalam itinerary ini.</p>
            </div>
        <?php else: ?>
            <?php foreach ($itineraryByDay as $dayNum => $items): ?>
                <div class="bg-surface border border-line rounded-3xl p-6 sm:p-8 shadow-soft">
                    <div class="flex items-center justify-between pb-4 border-b border-line mb-6">
                        <div class="flex items-center gap-3">
                            <span class="w-10 h-10 rounded-2xl bg-brand-500 text-white font-display font-extrabold text-base flex items-center justify-center shadow-soft">
                                H<?= esc($dayNum) ?>
                            </span>
                            <div>
                                <h3 class="font-display font-extrabold text-xl text-ink">Hari ke-<?= esc($dayNum) ?></h3>
                                <p class="text-xs text-ink-soft"><?= count($items) ?> aktivitas terencana</p>
                            </div>
                        </div>

                        <!-- Open Day in Google Maps -->
                        <?php
                            $destQuery = urlencode($trip['destination'] . ' ' . ($items[0]['title'] ?? ''));
                        ?>
                        <a href="https://www.google.com/maps/search/?api=1&query=<?= $destQuery ?>"
                           target="_blank" rel="noopener noreferrer"
                           class="px-3.5 py-1.5 rounded-full bg-canvas border border-line text-ink-soft hover:text-brand-600 text-xs font-bold transition inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-map-location-dot text-brand-500"></i>
                            <span>Rute di Maps</span>
                        </a>
                    </div>

                    <!-- Activities Timeline -->
                    <div class="space-y-4">
                        <?php foreach ($items as $item): ?>
                            <?php
                                $catIcons = [
                                    'food'        => 'fa-utensils text-amber-500 bg-amber-50',
                                    'attraction'  => 'fa-landmark text-emerald-500 bg-emerald-50',
                                    'activity'    => 'fa-person-hiking text-cyan-500 bg-cyan-50',
                                    'transport'   => 'fa-car text-blue-500 bg-blue-50',
                                    'shopping'    => 'fa-bag-shopping text-pink-500 bg-pink-50',
                                    'relaxation'  => 'fa-spa text-purple-500 bg-purple-50',
                                ];
                                $iconStyle = $catIcons[$item['category']] ?? 'fa-map-pin text-brand-500 bg-brand-50';
                                $isBookmarked = in_array($item['title'], $bookmarkedPlaces ?? []);
                            ?>
                            <div class="p-4 sm:p-5 rounded-2xl bg-canvas border border-line/80 hover:border-brand-300 transition flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                                <div class="flex items-start gap-3.5">
                                    <div class="w-10 h-10 rounded-xl <?= $iconStyle ?> flex items-center justify-center text-sm shrink-0 border border-line/40">
                                        <i class="fa-solid <?= explode(' ', $iconStyle)[0] ?>"></i>
                                    </div>
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2 mb-1">
                                            <span class="px-2.5 py-0.5 rounded-full bg-surface border border-line text-[11px] font-extrabold text-ink">
                                                <?= esc($item['time']) ?>
                                            </span>
                                            <span class="text-xs font-semibold text-ink-soft capitalize">
                                                <?= esc($item['category']) ?>
                                            </span>
                                        </div>

                                        <h4 class="font-display font-extrabold text-base text-ink leading-snug">
                                            <?= esc($item['title']) ?>
                                        </h4>

                                        <!-- Google Places Rating & Status -->
                                        <?php if (! empty($item['google_place']) && ! empty($item['google_place']['rating'])): ?>
                                            <div class="mt-1 flex items-center gap-2 flex-wrap text-xs">
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 text-amber-900 font-bold text-[11px] border border-amber-200/80 shadow-2xs">
                                                    <i class="fa-solid fa-star text-amber-500 text-[10px]"></i>
                                                    <span><?= number_format((float) $item['google_place']['rating'], 1) ?></span>
                                                    <?php if (! empty($item['google_place']['user_rating_count'])): ?>
                                                        <span class="text-ink-faint font-normal text-[10px]">(<?= number_format((int) $item['google_place']['user_rating_count']) ?> ulasan)</span>
                                                    <?php endif; ?>
                                                </span>

                                                <?php if ($item['google_place']['is_open'] !== null): ?>
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold <?= $item['google_place']['is_open'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' ?>">
                                                        <span class="w-1.5 h-1.5 rounded-full <?= $item['google_place']['is_open'] ? 'bg-emerald-500' : 'bg-rose-500' ?>"></span>
                                                        <?= $item['google_place']['is_open'] ? 'Buka Sekarang' : 'Tutup' ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (!empty($item['location'])): ?>
                                            <?php
                                                $mapQuery = (stripos($item['location'], $trip['destination']) !== false) 
                                                    ? $item['location'] 
                                                    : ($item['location'] . ', ' . $trip['destination']);
                                                $finalMapsUrl = ! empty($item['google_place']['google_maps_url']) 
                                                    ? $item['google_place']['google_maps_url'] 
                                                    : ('https://www.google.com/maps/search/?api=1&query=' . urlencode($mapQuery));
                                            ?>
                                            <div class="mt-1.5 flex items-center justify-between flex-wrap gap-2">
                                                <p class="text-xs text-ink-soft flex items-center gap-1.5 font-medium">
                                                    <i class="fa-solid fa-location-dot text-brand-500 text-xs shrink-0"></i>
                                                    <span><?= esc($item['location']) ?></span>
                                                </p>
                                                <a href="<?= esc($finalMapsUrl) ?>" 
                                                   target="_blank" rel="noopener noreferrer"
                                                   class="inline-flex items-center gap-1 text-[10px] font-bold text-brand-600 hover:text-brand-700 bg-brand-50 hover:bg-brand-100 px-2 py-0.5 rounded-md border border-brand-200/60 transition"
                                                   title="Buka titik lokasi di Google Maps">
                                                    <i class="fa-solid fa-diamond-turn-right text-[9px]"></i>
                                                    <span>Titik Maps</span>
                                                    <i class="fa-solid fa-arrow-up-right-from-square text-[8px] text-brand-400"></i>
                                                </a>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (!empty($item['notes'])): ?>
                                            <p class="text-xs text-ink mt-2 bg-surface/70 border border-line/60 rounded-xl p-2.5 leading-relaxed">
                                                <?= nl2br(esc($item['notes'])) ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="flex sm:flex-col items-center sm:items-end justify-between sm:justify-start gap-2 pt-2 sm:pt-0 border-t sm:border-t-0 border-line/60 shrink-0">
                                    <?php if (!empty($item['estimated_cost'])): ?>
                                        <span class="text-xs font-extrabold text-brand-600 bg-brand-50 border border-brand-200/80 px-3 py-1 rounded-full">
                                            Rp <?= number_format($item['estimated_cost'], 0, ',', '.') ?>
                                        </span>
                                    <?php endif; ?>

                                    <!-- Bookmark place button -->
                                    <?php if (auth()->loggedIn()): ?>
                                        <form action="<?= site_url('/bookmarks/toggle') ?>" method="POST">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="place_name" value="<?= esc($item['title']) ?>">
                                            <input type="hidden" name="place_location" value="<?= esc($item['location']) ?>">
                                            <input type="hidden" name="category" value="<?= esc($item['category'] === 'food' ? 'Kuliner' : 'Wisata') ?>">
                                            <button type="submit" class="px-3 py-1 rounded-full text-xs font-bold border transition flex items-center gap-1.5 <?= $isBookmarked ? 'bg-amber-500 text-white border-amber-500' : 'bg-surface border-line text-ink-soft hover:text-brand-600' ?>" title="Simpan tempat ini">
                                                <i class="<?= $isBookmarked ? 'fa-solid' : 'fa-regular' ?> fa-bookmark"></i>
                                                <span><?= $isBookmarked ? 'Tersimpan' : 'Simpan' ?></span>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- TAB 2: CUACA BMKG -->
    <div x-show="activeTab === 'weather'" x-transition class="bg-surface border border-line rounded-3xl p-6 sm:p-8 shadow-soft">
        <div class="flex items-center gap-3 mb-6 pb-4 border-b border-line">
            <div class="w-10 h-10 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center text-lg border border-sky-200 shadow-soft">
                <i class="fa-solid fa-cloud-sun-rain"></i>
            </div>
            <div>
                <h3 class="font-display font-extrabold text-xl text-ink">Prakiraan Cuaca Resmi BMKG</h3>
                <p class="text-xs text-ink-soft">Data resmi Badan Meteorologi, Klimatologi, dan Geofisika Indonesia</p>
            </div>
        </div>

        <?php if (!empty($weatherForecast['days'])): ?>
            <?php if (! empty($weatherForecast['accuracy_note'])): ?>
                <div class="mb-4 px-4 py-2.5 rounded-xl bg-amber-50 border border-amber-200/80 text-xs text-amber-900 flex items-center gap-2">
                    <i class="fa-solid fa-clock text-amber-600 shrink-0"></i>
                    <span><?= esc($weatherForecast['accuracy_note']) ?></span>
                </div>
            <?php endif; ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                <?php foreach ($weatherForecast['days'] as $w): ?>
                    <div class="p-4 rounded-2xl bg-canvas border border-line flex flex-col justify-between shadow-2xs">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-extrabold text-ink"><?= esc($w['date']) ?></span>
                                <span class="text-[10px] font-bold text-ink-faint">Hari ke-<?= esc($w['day']) ?></span>
                            </div>
                            <div class="flex items-center gap-3 my-3">
                                <?php if (!empty($w['icon_url'])): ?>
                                    <img src="<?= esc($w['icon_url']) ?>" alt="Weather Icon" class="w-12 h-12 object-contain">
                                <?php else: ?>
                                    <i class="fa-solid fa-cloud-sun text-3xl text-amber-500"></i>
                                <?php endif; ?>
                                <div>
                                    <p class="font-display font-bold text-base text-ink"><?= esc($w['condition']) ?></p>
                                    <p class="text-xs text-ink-soft font-semibold"><?= esc($w['temp_min']) ?>°C - <?= esc($w['temp_max']) ?>°C</p>
                                </div>
                            </div>
                        </div>
                        <?php if (!empty($w['advice'])): ?>
                            <p class="text-[11px] text-ink-soft bg-surface p-2.5 rounded-xl border border-line/60 italic mt-2">
                                <i class="fa-solid fa-circle-info text-sky-500 mr-1"></i><?= esc($w['advice']) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-xs text-ink-soft text-center py-8">Informasi cuaca sedang disinkronisasi.</p>
        <?php endif; ?>
    </div>

    <!-- TAB 3: SMART PACKING LIST -->
    <div x-show="activeTab === 'packing'" x-transition class="bg-surface border border-line rounded-3xl p-6 sm:p-8 shadow-soft">
        <div class="flex items-center gap-3 mb-6 pb-4 border-b border-line">
            <div class="w-10 h-10 rounded-2xl bg-brand-50 text-brand-500 flex items-center justify-center text-lg border border-brand-200 shadow-soft">
                <i class="fa-solid fa-suitcase-rolling"></i>
            </div>
            <div>
                <h3 class="font-display font-extrabold text-xl text-ink">Smart Packing List</h3>
                <p class="text-xs text-ink-soft">Daftar perlengkapan kurasi spesifik untuk destinasi <?= esc($trip['destination']) ?></p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <?php foreach ($packingByCategory as $catName => $pItems): ?>
                <div class="p-5 rounded-2xl bg-canvas border border-line">
                    <h4 class="font-display font-extrabold text-sm text-ink mb-3 pb-2 border-b border-line flex items-center gap-2">
                        <i class="fa-solid fa-box-open text-brand-500 text-xs"></i>
                        <span><?= esc($catName) ?></span>
                        <span class="text-[11px] font-normal text-ink-faint">(<?= count($pItems) ?> item)</span>
                    </h4>
                    <ul class="space-y-2">
                        <?php foreach ($pItems as $pi): ?>
                            <li class="flex items-center gap-2.5 text-xs text-ink font-medium">
                                <i class="fa-regular fa-circle-check text-brand-500"></i>
                                <span><?= esc($pi['item_name']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- TAB 4: WORST-CASE SCENARIOS -->
    <div x-show="activeTab === 'worstcases'" x-transition class="bg-surface border border-line rounded-3xl p-6 sm:p-8 shadow-soft">
        <div class="flex items-center gap-3 mb-6 pb-4 border-b border-line">
            <div class="w-10 h-10 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg border border-rose-200 shadow-soft">
                <i class="fa-solid fa-shield-heart"></i>
            </div>
            <div>
                <h3 class="font-display font-extrabold text-xl text-ink">Rencana Cadangan & Mitigasi Risiko</h3>
                <p class="text-xs text-ink-soft">Persiapan skenario tak terduga agar liburan tetap aman dan lancar</p>
            </div>
        </div>

        <div class="space-y-4">
            <?php foreach ($worstCases as $wc): ?>
                <div class="p-5 rounded-2xl bg-canvas border border-line">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-xs shrink-0 mt-0.5">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                        </div>
                        <div>
                            <h4 class="font-display font-extrabold text-sm text-ink">
                                <?= esc($wc['scenario']) ?>
                            </h4>
                            <p class="text-xs text-ink-soft mt-1">
                                <strong class="text-ink">Dampak:</strong> <?= esc($wc['impact']) ?>
                            </p>
                            <div class="mt-3 p-3 rounded-xl bg-surface border border-brand-200/60 text-xs text-brand-900 font-medium">
                                <strong class="text-brand-700 block mb-0.5"><i class="fa-solid fa-lightbulb mr-1 text-amber-500"></i>Rencana Cadangan:</strong>
                                <?= esc($wc['backup_plan']) ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- TAB 5: HOTEL & PENGINAPAN (Booking.com) -->
    <div x-show="activeTab === 'hotel'" x-transition class="bg-surface border border-line rounded-3xl p-6 sm:p-8 shadow-soft space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-line">
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-brand-600">Akomodasi Terverifikasi</span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#003580] text-white">
                        <i class="fa-solid fa-hotel text-[9px]"></i> Booking.com Live
                    </span>
                </div>
                <h3 class="font-display font-extrabold text-2xl text-ink mt-1">Rekomendasi Penginapan di <?= esc($trip['destination']) ?></h3>
                <?php
                    $pubDuration = max(1, (int) round((strtotime((string) $trip['end_date']) - strtotime((string) $trip['start_date'])) / 86400) + 1);
                    $pubNights = max(1, min(6, $pubDuration - 1));
                    $pubCheckout = strtotime((string) $trip['end_date']) > strtotime((string) $trip['start_date'])
                        ? (string) $trip['end_date']
                        : date('Y-m-d', strtotime((string) $trip['start_date'] . " +{$pubNights} days"));
                ?>
                <p class="text-xs text-ink-soft mt-0.5">
                    Pilihan properti valid di Booking.com untuk periode <span class="font-semibold text-ink"><?= date('d M Y', strtotime($trip['start_date'])) ?> &mdash; <?= date('d M Y', strtotime($pubCheckout)) ?></span>.
                </p>
            </div>
            <a href="<?= esc(\App\Libraries\Booking\BookingService::buildPropertyUrl('', (string) $trip['destination'], (string) $trip['start_date'], $pubCheckout, (int) ($trip['people_count'] ?? 2))) ?>" target="_blank" rel="noopener"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#003580] hover:bg-[#00224f] text-white text-xs font-bold transition shadow-sm self-start sm:self-auto">
                <span>Buka Booking.com</span>
                <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
            </a>
        </div>

        <?php if (empty($hotels)): ?>
            <div class="text-center py-12 bg-canvas rounded-2xl border border-line p-6">
                <div class="w-12 h-12 rounded-full bg-brand-50 text-brand-500 flex items-center justify-center mx-auto mb-3">
                    <i class="fa-solid fa-bed text-xl"></i>
                </div>
                <h4 class="font-bold text-sm text-ink mb-1">Telusuri Hotel Terverifikasi di Booking.com</h4>
                <p class="text-xs text-ink-soft max-w-md mx-auto mb-4">
                    Anda dapat melihat properti valid dan melakukan transaksi pemesanan langsung di Booking.com sesuai jadwal perjalanan ini.
                </p>
                <a href="<?= esc(\App\Libraries\Booking\BookingService::buildPropertyUrl('', (string) $trip['destination'], (string) $trip['start_date'], $pubCheckout, (int) ($trip['people_count'] ?? 2))) ?>" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#003580] hover:bg-[#00224f] text-white rounded-full text-xs font-bold transition">
                    <span>Cari Hotel Valid di <?= esc($trip['destination']) ?></span>
                    <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <?php foreach ($hotels as $hotel): ?>
                    <div class="bg-canvas rounded-2xl border border-line overflow-hidden shadow-soft hover:shadow-lift hover:border-brand-300 transition flex flex-col justify-between group">
                        <div>
                            <!-- Hotel Image -->
                            <div class="relative aspect-video w-full overflow-hidden bg-stone-200">
                                <img src="<?= esc($hotel['image_url']) ?>" alt="<?= esc($hotel['name']) ?>"
                                     class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                                     onerror="this.onerror=null; this.src='<?= base_url('img/destinations/yogyakarta.jpg') ?>'">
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
                                    <p class="text-xs text-ink-faint flex items-center gap-1.5 line-clamp-1">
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

                        <div class="p-5 pt-0">
                            <div class="pt-3 border-t border-line flex items-center justify-between gap-3">
                                <div>
                                    <span class="text-[10px] text-ink-faint block uppercase tracking-wider">Estimasi Harga</span>
                                    <span class="font-bold text-sm text-brand-600"><?= esc($hotel['price_string']) ?></span>
                                </div>
                                <a href="<?= esc($hotel['link']) ?>" target="_blank" rel="noopener"
                                   class="px-4 py-2 rounded-xl bg-[#003580] hover:bg-[#00224f] text-white text-xs font-bold transition flex items-center gap-1.5 shadow-sm shrink-0">
                                    <span>Pesan</span>
                                    <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="pt-4 border-t border-line flex items-center justify-between text-xs text-ink-faint">
                <p><i class="fa-solid fa-circle-info mr-1 text-brand-500"></i> Rekomendasi hotel diperbarui otomatis sesuai jadwal dan destinasi trip via Booking.com API.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Bottom Action Card -->
    <div class="mt-12 bg-linear-to-r from-brand-50 to-orange-50 border border-brand-200/80 rounded-3xl p-6 sm:p-8 text-center shadow-soft">
        <h3 class="font-display font-extrabold text-2xl text-ink">Tertarik Berkelana ke <?= esc($trip['destination']) ?>?</h3>
        <p class="text-xs text-ink-soft max-w-xl mx-auto mt-2 leading-relaxed">
            Salin rencana liburan ini ke akun KELANA-mu secara gratis! Kamu bisa bebas mengatur ulang urutan aktivitas dengan drag-and-drop, menyesuaikan budget rombongan, atau menambahkan tempat favoritmu.
        </p>
        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <?php if (auth()->loggedIn()): ?>
                <form action="<?= site_url('/trips/' . $trip['id'] . '/fork') ?>" method="POST">
                    <?= csrf_field() ?>
                    <button type="submit" class="px-7 py-3 rounded-full bg-brand-500 hover:bg-brand-600 text-white font-extrabold text-xs shadow-lift hover:scale-102 transition inline-flex items-center gap-2">
                        <i class="fa-solid fa-code-fork"></i>
                        <span>Salin Trip Ini (Fork)</span>
                    </button>
                </form>
            <?php else: ?>
                <a href="<?= site_url('/register?redirect=' . urlencode(current_url())) ?>" class="px-7 py-3 rounded-full bg-brand-500 hover:bg-brand-600 text-white font-extrabold text-xs shadow-lift hover:scale-102 transition inline-flex items-center gap-2">
                    <i class="fa-solid fa-sparkles"></i>
                    <span>Daftar & Salin Trip Ini</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
