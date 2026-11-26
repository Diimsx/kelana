<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-display font-extrabold text-ink flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-brand-500 text-white flex items-center justify-center text-sm shadow-soft">
                    <i class="fa-solid fa-gavel"></i>
                </span>
                <span>Eskalasi & Banding Sanksi</span>
            </h1>
            <p class="text-xs text-ink-soft">Tinjau permohonan banding dari pengguna yang terkena suspend atau ban.</p>
        </div>
        <a href="<?= site_url('/admin') ?>" class="px-4 py-2 bg-canvas hover:bg-brand-50 text-ink-soft hover:text-brand-600 border border-line font-bold text-xs rounded-full transition shadow-soft flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left text-[11px]"></i>
            <span>Dashboard Admin</span>
        </a>
    </div>

    <?php if (empty($appeals)): ?>
        <div class="bg-surface rounded-card p-12 text-center border border-dashed border-line text-ink-faint text-xs shadow-soft">
            <i class="fa-solid fa-gavel text-3xl mb-2 text-ink-faint/60"></i>
            <h3 class="font-display font-bold text-ink">Tidak Ada Banding Tertunda</h3>
            <p class="text-ink-faint mt-1">Seluruh permohonan banding telah diselesaikan.</p>
        </div>
    <?php else: ?>
        <div class="space-y-6">
            <?php foreach ($appeals as $app): ?>
                <div class="bg-surface rounded-card border border-line p-6 shadow-soft space-y-4">
                    <div class="flex justify-between items-start">
                        <div>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase bg-amber-100 text-amber-800">
                                Sanksi Terkena: <?= strtoupper($app['sanction_type']) ?>
                            </span>
                            <h3 class="font-display font-bold text-ink text-sm mt-2">
                                Permohonan Banding dari @<?= esc($app['username']) ?><?= ! empty($app['email']) ? ' (' . esc($app['email']) . ')' : '' ?>
                            </h3>
                            <p class="text-xs text-ink-faint">Diajukan pada: <?= date('d M Y H:i', strtotime($app['created_at'])) ?></p>
                        </div>
                    </div>

                    <div class="p-3 bg-canvas rounded-2xl border border-line text-xs text-ink-soft">
                        <span class="font-bold text-ink block mb-1">Alasan Sanksi Awal:</span>
                        <p class="italic">&ldquo;<?= esc($app['sanction_reason']) ?>&rdquo;</p>
                    </div>

                    <div class="p-3 bg-brand-50 rounded-2xl border border-brand-200/80 text-xs text-brand-900">
                        <span class="font-bold text-brand-700 block mb-1">Argumen / Pembelaan Pengguna:</span>
                        <p><?= esc($app['reason']) ?></p>
                    </div>

                    <form action="<?= site_url('/admin/appeals/' . $app['id'] . '/decide') ?>" method="post" class="pt-3 border-t border-line space-y-3">
                        <?= csrf_field() ?>
                        <div>
                            <label class="block text-xs font-bold text-ink mb-1">Catatan Keputusan Super Admin <span class="text-danger-500">*</span></label>
                            <input type="text" name="decision_note" required placeholder="Tuliskan pertimbangan diterimanya atau ditolaknya banding..."
                                   class="w-full p-2.5 text-xs rounded-xl bg-canvas border border-line focus:ring-2 focus:ring-brand-500 text-ink">
                        </div>

                        <div class="flex justify-end gap-2">
                            <button type="submit" name="decision" value="reject" class="px-4 py-2 bg-danger-500 hover:bg-danger-600 text-white font-bold text-xs rounded-full shadow-soft transition">
                                Tolak Banding
                            </button>
                            <button type="submit" name="decision" value="approve" class="px-5 py-2 bg-success-500 hover:bg-success-600 text-white font-bold text-xs rounded-full shadow-soft transition">
                                Setujui & Cabut Sanksi &rarr;
                            </button>
                        </div>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
