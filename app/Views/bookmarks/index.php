<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8" x-data="{
    editingBookmark: null,
    editNotes: '',
    editCategory: 'Wisata',
    openEdit(bm) {
        this.editingBookmark = bm;
        this.editNotes = bm.notes || '';
        this.editCategory = bm.category || 'Wisata';
    }
}">
    <!-- Header Hero -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-brand-50 border border-brand-200/80 text-brand-700 text-xs font-bold mb-2">
                <i class="fa-solid fa-bookmark text-brand-500"></i>
                <span>Koleksi Pribadi</span>
            </div>
            <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-ink tracking-tight">
                Tempat Tersimpan
            </h1>
            <p class="text-ink-soft text-sm mt-1">
                Kumpulan objek wisata, kuliner legendaris, dan tempat favorit yang ingin kamu kunjungi berikutnya.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="<?= site_url('/explore') ?>" class="px-5 py-2.5 rounded-full border border-line bg-surface text-ink text-xs font-bold hover:bg-canvas transition inline-flex items-center gap-2 shadow-2xs">
                <i class="fa-solid fa-compass text-brand-500"></i>
                <span>Jelajahi Tempat Baru</span>
            </a>
            <a href="<?= site_url('/trips/new') ?>" class="px-5 py-2.5 rounded-full bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold transition inline-flex items-center gap-2 shadow-lift">
                <i class="fa-solid fa-wand-magic-sparkles"></i>
                <span>Buat Trip Baru</span>
            </a>
        </div>
    </div>

    <!-- Filter Bar (Search + Categories) -->
    <div class="bg-surface border border-line rounded-3xl p-4 sm:p-5 shadow-soft mb-8">
        <form action="<?= site_url('/bookmarks') ?>" method="GET" class="flex flex-col md:flex-row gap-4">
            <!-- Search Input -->
            <div class="relative flex-1">
                <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-ink-faint text-sm"></i>
                <input type="text" name="q" value="<?= esc($search) ?>" placeholder="Cari nama tempat, lokasi, atau catatan pribadimu..."
                       class="w-full pl-11 pr-4 py-2.5 rounded-2xl bg-canvas border border-line text-xs font-medium text-ink placeholder:text-ink-faint focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 transition">
            </div>

            <!-- Submit Search Button -->
            <button type="submit" class="px-6 py-2.5 rounded-2xl bg-brand-500 text-white text-xs font-bold hover:bg-brand-600 transition shadow-soft">
                Cari
            </button>
        </form>

        <!-- Category Pills -->
        <div class="flex items-center gap-2 overflow-x-auto pt-4 mt-3 border-t border-line/60 no-scrollbar">
            <span class="text-[11px] font-bold text-ink-faint uppercase tracking-wider mr-1 shrink-0">Kategori:</span>
            <?php foreach ($categories as $cat): ?>
                <a href="<?= site_url('/bookmarks?' . http_build_query(array_merge($_GET, ['category' => $cat]))) ?>"
                   class="px-3.5 py-1.5 rounded-full text-xs font-bold transition shrink-0 <?= $category === $cat ? 'bg-brand-500 text-white shadow-2xs' : 'bg-canvas text-ink-soft hover:bg-brand-50 hover:text-brand-600 border border-line/60' ?>">
                    <?php if ($cat === 'Wisata'): ?><i class="fa-solid fa-camera mr-1"></i><?php endif; ?>
                    <?php if ($cat === 'Kuliner'): ?><i class="fa-solid fa-utensils mr-1"></i><?php endif; ?>
                    <?php if ($cat === 'Penginapan'): ?><i class="fa-solid fa-hotel mr-1"></i><?php endif; ?>
                    <?php if ($cat === 'Belanja'): ?><i class="fa-solid fa-bag-shopping mr-1"></i><?php endif; ?>
                    <?php if ($cat === 'Aktivitas'): ?><i class="fa-solid fa-person-hiking mr-1"></i><?php endif; ?>
                    <?= esc($cat) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Bookmarks Grid -->
    <?php if (empty($bookmarks)): ?>
        <div class="text-center py-16 bg-surface border border-line rounded-3xl p-8 max-w-lg mx-auto shadow-soft">
            <div class="w-16 h-16 rounded-3xl bg-brand-50 text-brand-500 mx-auto flex items-center justify-center text-2xl mb-4 border border-brand-200/60 shadow-soft">
                <i class="fa-regular fa-bookmark"></i>
            </div>
            <h3 class="font-display font-extrabold text-xl text-ink">Belum Ada Tempat Tersimpan</h3>
            <p class="text-xs text-ink-soft mt-1.5 leading-relaxed">
                Temukan spot wisata menarik dan kuliner autentik di halaman Jelajah atau Trip Planner, lalu klik tombol bookmark untuk menyimpannya di sini.
            </p>
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <a href="<?= site_url('/explore') ?>" class="px-5 py-2.5 rounded-full bg-brand-500 text-white text-xs font-bold hover:bg-brand-600 transition shadow-lift inline-flex items-center gap-2">
                    <i class="fa-solid fa-compass"></i>
                    <span>Jelajah Destinasi</span>
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($bookmarks as $bm): ?>
                <?php
                    $catColors = [
                        'Kuliner'    => 'bg-amber-50 text-amber-700 border-amber-200/80',
                        'Wisata'     => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
                        'Penginapan' => 'bg-indigo-50 text-indigo-700 border-indigo-200/80',
                        'Belanja'    => 'bg-pink-50 text-pink-700 border-pink-200/80',
                        'Aktivitas'  => 'bg-cyan-50 text-cyan-700 border-cyan-200/80',
                    ];
                    $badgeStyle = $catColors[$bm['category']] ?? 'bg-brand-50 text-brand-700 border-brand-200/80';
                ?>
                <div class="bg-surface border border-line rounded-3xl p-5 shadow-soft hover:shadow-lift transition flex flex-col justify-between group">
                    <div>
                        <!-- Header with Category and Remove action -->
                        <div class="flex items-start justify-between gap-3 mb-3">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border text-[11px] font-bold <?= $badgeStyle ?>">
                                <?php if ($bm['category'] === 'Kuliner'): ?>
                                    <i class="fa-solid fa-utensils text-xs"></i>
                                <?php elseif ($bm['category'] === 'Wisata'): ?>
                                    <i class="fa-solid fa-landmark text-xs"></i>
                                <?php elseif ($bm['category'] === 'Penginapan'): ?>
                                    <i class="fa-solid fa-hotel text-xs"></i>
                                <?php else: ?>
                                    <i class="fa-solid fa-map-pin text-xs"></i>
                                <?php endif; ?>
                                <span><?= esc($bm['category']) ?></span>
                            </span>

                            <form action="<?= site_url('/bookmarks/' . $bm['id'] . '/delete') ?>" method="POST" onsubmit="return confirm('Hapus tempat ini dari koleksi tersimpan?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="w-8 h-8 rounded-full bg-canvas text-ink-faint hover:text-danger-500 hover:bg-danger-50 flex items-center justify-center transition text-xs" title="Hapus dari tersimpan">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </form>
                        </div>

                        <!-- Place Name -->
                        <h3 class="font-display font-extrabold text-lg text-ink group-hover:text-brand-600 transition leading-snug">
                            <?= esc($bm['place_name']) ?>
                        </h3>

                        <!-- Location -->
                        <?php if (!empty($bm['place_location'])): ?>
                            <p class="text-xs text-ink-soft flex items-center gap-1.5 mt-1.5 font-medium">
                                <i class="fa-solid fa-location-dot text-brand-500 text-xs shrink-0"></i>
                                <span class="line-clamp-1"><?= esc($bm['place_location']) ?></span>
                            </p>
                        <?php endif; ?>

                        <!-- User Notes -->
                        <div class="mt-4 p-3 rounded-2xl bg-canvas border border-line/70 text-xs text-ink-soft relative">
                            <div class="flex items-center justify-between text-[10px] font-bold text-ink-faint uppercase tracking-wider mb-1">
                                <span><i class="fa-regular fa-note-sticky mr-1"></i> Catatan Kamu</span>
                                <button @click="openEdit(<?= esc(json_encode($bm)) ?>)" class="text-brand-600 hover:underline">
                                    Edit
                                </button>
                            </div>
                            <p class="italic text-[11px] <?= !empty($bm['notes']) ? 'text-ink font-medium' : 'text-ink-faint' ?>">
                                <?= !empty($bm['notes']) ? nl2br(esc($bm['notes'])) : 'Belum ada catatan khusus. Klik edit untuk menulis rekomendasi menu atau tips.' ?>
                            </p>
                        </div>
                    </div>

                    <!-- Footer Action Buttons -->
                    <div class="pt-5 mt-5 border-t border-line/60 flex items-center gap-2">
                        <!-- Direct Google Maps Link -->
                        <a href="https://www.google.com/maps/search/?api=1&query=<?= urlencode($bm['place_name'] . ' ' . ($bm['place_location'] ?? '')) ?>"
                           target="_blank" rel="noopener noreferrer"
                           class="flex-1 px-3 py-2 rounded-2xl bg-canvas border border-line text-ink-soft hover:text-brand-600 text-xs font-bold text-center transition inline-flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-map-location-dot text-brand-500"></i>
                            <span>Buka Maps</span>
                        </a>

                        <!-- Plan Trip with this place -->
                        <a href="<?= site_url('/trips/new?destination=' . urlencode($bm['place_name'])) ?>"
                           class="flex-1 px-3 py-2 rounded-2xl bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold text-center transition inline-flex items-center justify-center gap-1.5 shadow-soft">
                            <i class="fa-solid fa-wand-magic-sparkles"></i>
                            <span>Buat Trip</span>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($pager): ?>
            <div class="mt-10 flex justify-center">
                <?= $pager->links() ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Edit Notes Modal -->
    <div x-show="editingBookmark" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-ink/50 backdrop-blur-xs transition-opacity" @click="editingBookmark = null"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative bg-surface rounded-3xl max-w-md w-full p-6 shadow-lift border border-line" @click.stop>
                <div class="flex items-center justify-between pb-3 border-b border-line mb-4">
                    <h3 class="font-display font-extrabold text-base text-ink">Edit Catatan Tempat</h3>
                    <button @click="editingBookmark = null" class="w-8 h-8 rounded-full bg-canvas text-ink-faint hover:text-ink flex items-center justify-center text-xs">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <template x-if="editingBookmark">
                    <form :action="'<?= site_url('/bookmarks/') ?>' + editingBookmark.id + '/update'" method="POST" class="space-y-4">
                        <?= csrf_field() ?>
                        <div>
                            <label class="block text-xs font-bold text-ink mb-1">Nama Tempat</label>
                            <p class="text-xs text-ink-soft font-semibold" x-text="editingBookmark.place_name"></p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-ink mb-1">Kategori</label>
                            <select name="category" x-model="editCategory" class="w-full px-3 py-2 rounded-2xl bg-canvas border border-line text-xs font-semibold text-ink focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                <option value="Wisata">Wisata</option>
                                <option value="Kuliner">Kuliner</option>
                                <option value="Penginapan">Penginapan</option>
                                <option value="Belanja">Belanja</option>
                                <option value="Aktivitas">Aktivitas</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-ink mb-1">Catatan Pribadi</label>
                            <textarea name="notes" x-model="editNotes" rows="3" placeholder="Contoh: Pesan sambal matah level 3, datang sebelum jam 5 sore untuk dapat sunset."
                                      class="w-full px-3 py-2.5 rounded-2xl bg-canvas border border-line text-xs font-medium text-ink focus:outline-none focus:ring-2 focus:ring-brand-500/30"></textarea>
                        </div>

                        <div class="flex justify-end gap-2 pt-2 border-t border-line">
                            <button type="button" @click="editingBookmark = null" class="px-4 py-2 rounded-full border border-line bg-canvas text-xs font-bold text-ink">Batal</button>
                            <button type="submit" class="px-5 py-2 rounded-full bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold shadow-soft">Simpan Perubahan</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
