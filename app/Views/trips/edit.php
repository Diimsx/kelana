<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="max-w-4xl mx-auto space-y-6" x-data="tripEditor()">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-display font-extrabold text-ink">Edit Manual Rencana Liburan</h1>
            <p class="text-xs text-ink-soft">Perubahan manual akan disimpan secara otomatis sebagai <strong class="text-brand-600">versi baru (Versi <?= $version['version_no'] + 1 ?>)</strong> tanpa menimpa versi sebelumnya.</p>
        </div>
        <a href="<?= site_url('/trips/' . $trip['id']) ?>" class="px-5 py-2.5 bg-canvas hover:bg-brand-50 text-ink-soft hover:text-brand-600 border border-line font-bold text-xs rounded-full transition shadow-soft flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left text-[11px]"></i>
            <span>Batal & Kembali</span>
        </a>
    </div>

    <form action="<?= site_url('/trips/' . $trip['id'] . '/edit') ?>" method="post" class="space-y-6">
        <?= csrf_field() ?>

        <div class="bg-surface rounded-card border border-line p-6 shadow-soft space-y-4">
            <h2 class="text-xs font-display font-bold text-ink uppercase tracking-wider">Ringkasan Versi</h2>
            <textarea name="summary" rows="2" class="w-full p-3 text-xs rounded-xl bg-canvas border border-line focus:ring-2 focus:ring-brand-500 text-ink"><?= esc($version['summary']) ?></textarea>
        </div>

        <div class="bg-surface rounded-card border border-line p-6 shadow-soft space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b border-line pb-4 gap-3">
                <div>
                    <h2 class="text-xs font-display font-bold text-ink uppercase tracking-wider">Daftar Jadwal Perjalanan</h2>
                    <p class="text-[11px] text-ink-faint">Atur waktu, lokasi, dan perkiraan biaya setiap aktivitas</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="sortItems()" title="Urutkan seluruh kegiatan berdasarkan Hari dan Jam"
                            class="px-3.5 py-2 bg-canvas hover:bg-line text-ink-soft hover:text-ink font-bold text-xs rounded-full border border-line transition flex items-center gap-1.5 shadow-sm cursor-pointer">
                        <i class="fa-solid fa-arrow-down-short-wide text-[11px] text-brand-600"></i>
                        <span>Urutkan Waktu</span>
                    </button>
                    <button type="button" @click="addItem()" class="px-4 py-2 bg-brand-50 hover:bg-brand-100 text-brand-700 font-bold text-xs rounded-full transition flex items-center gap-1.5 shadow-sm cursor-pointer">
                        <i class="fa-solid fa-plus text-[10px]"></i>
                        <span>Tambah Kegiatan</span>
                    </button>
                </div>
            </div>

            <div class="space-y-4">
                <template x-for="(item, idx) in items" :key="idx">
                    <div class="p-4 rounded-2xl bg-canvas border border-line hover:border-brand-200 transition space-y-3 relative">
                        <div class="grid grid-cols-1 sm:grid-cols-6 gap-3 text-xs">
                            <div class="sm:col-span-1">
                                <label class="block text-[11px] font-bold text-ink-soft mb-1">Hari</label>
                                <input type="number" :name="'items[' + idx + '][day]'" x-model="item.day" @change="sortItems()" min="1" max="7" required
                                       class="w-full p-2.5 rounded-xl bg-surface border border-line font-bold text-ink focus:ring-2 focus:ring-brand-500">
                            </div>
                            <div class="sm:col-span-1">
                                <label class="block text-[11px] font-bold text-ink-soft mb-1">Waktu</label>
                                <input type="time" :name="'items[' + idx + '][time]'" x-model="item.time" @change="sortItems()" required
                                       class="w-full p-2.5 rounded-xl bg-surface border border-line text-ink focus:ring-2 focus:ring-brand-500">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-bold text-ink-soft mb-1">Judul Kegiatan</label>
                                <input type="text" :name="'items[' + idx + '][title]'" x-model="item.title" required placeholder="Nama aktivitas"
                                       class="w-full p-2.5 rounded-xl bg-surface border border-line font-bold text-ink focus:ring-2 focus:ring-brand-500">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-bold text-ink-soft mb-1">Lokasi</label>
                                <input type="text" :name="'items[' + idx + '][location]'" x-model="item.location" placeholder="Lokasi tempat"
                                       class="w-full p-2.5 rounded-xl bg-surface border border-line text-ink focus:ring-2 focus:ring-brand-500">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-6 gap-3 text-xs">
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-bold text-ink-soft mb-1">Kategori</label>
                                <select :name="'items[' + idx + '][category]'" x-model="item.category" class="w-full p-2.5 rounded-xl bg-surface border border-line text-ink focus:ring-2 focus:ring-brand-500">
                                    <option value="food">Kuliner (food)</option>
                                    <option value="attraction">Wisata (attraction)</option>
                                    <option value="activity">Aktivitas (activity)</option>
                                    <option value="transport">Transportasi (transport)</option>
                                    <option value="lodging">Penginapan (lodging)</option>
                                    <option value="shopping">Belanja (shopping)</option>
                                    <option value="other">Lainnya (other)</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-bold text-ink-soft mb-1">Biaya (<?= esc($trip['currency']) ?>)</label>
                                <input type="number" :name="'items[' + idx + '][estimated_cost]'" x-model="item.estimated_cost" min="0" step="1000"
                                       class="w-full p-2.5 rounded-xl bg-surface border border-line font-bold text-ink focus:ring-2 focus:ring-brand-500">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-bold text-ink-soft mb-1">Catatan Tambahan</label>
                                <input type="text" :name="'items[' + idx + '][notes]'" x-model="item.notes" placeholder="Tips / catatan"
                                       class="w-full p-2.5 rounded-xl bg-surface border border-line text-ink focus:ring-2 focus:ring-brand-500">
                            </div>
                        </div>

                        <div class="flex justify-end pt-1">
                            <button type="button" @click="removeItem(idx)" class="text-danger-500 hover:text-danger-600 text-xs font-semibold flex items-center gap-1 transition">
                                <i class="fa-regular fa-trash-can text-[11px]"></i>
                                <span>Hapus Baris</span>
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="<?= site_url('/trips/' . $trip['id']) ?>" class="px-6 py-2.5 bg-canvas hover:bg-line text-ink-soft font-bold text-xs rounded-full border border-line transition">
                Batal
            </a>
            <button type="submit" class="px-7 py-2.5 bg-brand-500 hover:bg-brand-600 text-white font-extrabold text-xs rounded-full shadow-soft transition">
                Simpan Sebagai Versi Baru &rarr;
            </button>
        </div>
    </form>
</div>

<script>
function tripEditor() {
    return {
        items: <?= json_encode($itinerary) ?>,
        sortItems() {
            this.items.sort((a, b) => {
                const dayA = parseInt(a.day) || 1;
                const dayB = parseInt(b.day) || 1;
                if (dayA !== dayB) return dayA - dayB;
                const timeA = (a.time || '00:00').trim();
                const timeB = (b.time || '00:00').trim();
                return timeA.localeCompare(timeB);
            });
        },
        addItem() {
            const maxDay = this.items.length > 0
                ? Math.max(...this.items.map(i => parseInt(i.day) || 1))
                : 1;
            this.items.push({
                day: maxDay,
                time: '12:00',
                title: '',
                location: '',
                category: 'activity',
                estimated_cost: 0,
                notes: ''
            });
            this.sortItems();
        },
        removeItem(idx) {
            this.items.splice(idx, 1);
        }
    };
}
</script>
<?= $this->endSection() ?>
